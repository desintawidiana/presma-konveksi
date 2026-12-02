<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\TanganiGalatDb;
use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Inventaris & Aset (Owner).
 *  - Bahan baku : stok adalah jumlah transaksi_bahan (tidak boleh diubah langsung).
 *                 Mengubah jumlah = stok opname dengan alasan; "hapus" = nonaktifkan
 *                 (hanya jika stok 0 dan tidak ada pembelian berjalan).
 *  - Aset tetap : tabel aset_tetap (database/perubahan/002_inventaris_aset.sql).
 *  - Riwayat    : transaksi_bahan (pergerakan stok) + riwayat_inventaris (data/penambahan/penonaktifan).
 */
class InventarisController extends Controller
{
    use TanganiGalatDb;

    private const KONDISI = [
        'BAIK' => 'Baik',
        'PERLU_SERVIS' => 'Perlu servis',
        'RUSAK' => 'Rusak',
    ];

    private const AKTIVITAS_STOK = [
        'MASUK' => 'Penerimaan stok',
        'KELUAR' => 'Pengeluaran stok',
        'PEMAKAIAN_WO' => 'Pemakaian produksi',
        'OPNAME' => 'Stok opname',
        'PENYESUAIAN' => 'Penyesuaian stok',
    ];

    private const ALASAN_STOK = [
        'MASUK' => 'Penerimaan pembelian',
        'PEMAKAIAN_WO' => 'Pemakaian Work Order',
    ];

    // ------------------------------------------------------------------ daftar

    public function index(): JsonResponse
    {
        $stok = DB::table('v_stok_bahan as v')
            ->join('bahan_baku as b', 'b.id', '=', 'v.id')
            ->where('b.aktif', 1)
            ->orderBy('v.nama')
            ->get(['v.*', 'b.lokasi', 'b.penting']);

        // harga satuan dari pembelian terakhir yang sudah diterima, untuk estimasi nilai persediaan
        $harga = [];
        $baris = DB::table('pembelian_item as i')
            ->join('pembelian as p', 'p.id', '=', 'i.pembelian_id')
            ->where('p.status', 'DITERIMA')
            ->orderByDesc('i.id')
            ->get(['i.bahan_id', 'i.harga_satuan']);
        foreach ($baris as $h) {
            $harga[$h->bahan_id] ??= (float) $h->harga_satuan;
        }

        $bahan = $stok->map(function ($b) use ($harga) {
            $jumlah = (float) $b->stok_tersedia;
            $hargaTerakhir = $harga[$b->id] ?? null;

            return [
                'id' => (int) $b->id,
                'kode' => $this->kodeBahan((int) $b->id),
                'nama' => $b->nama,
                'warna' => $b->warna,
                'jenis_bahan' => $b->jenis_bahan,
                'satuan' => $b->satuan,
                'stok' => $jumlah,
                'minimum' => (float) $b->stok_minimum,
                'lokasi' => $b->lokasi,
                'penting' => (bool) $b->penting,
                'supplier' => $b->supplier,
                'status' => $jumlah <= 0 ? 'Habis' : ((int) $b->menipis === 1 ? 'Menipis' : 'Aman'),
                'harga_terakhir' => $hargaTerakhir,
                'nilai' => $hargaTerakhir === null ? 0.0 : round($jumlah * $hargaTerakhir, 2),
            ];
        })->values();

        $aset = DB::table('aset_tetap')->where('aktif', 1)->orderBy('nama')->get()->map(fn ($a) => [
            'id' => (int) $a->id,
            'kode' => $this->kodeAset((int) $a->id),
            'nama' => $a->nama,
            'jumlah' => (int) $a->jumlah,
            'satuan' => $a->satuan,
            'lokasi' => $a->lokasi,
            'kondisi' => $a->kondisi,
            'kondisi_label' => self::KONDISI[$a->kondisi] ?? $a->kondisi,
        ])->values();

        $pembelian = $this->pembelian();

        return response()->json([
            'message' => 'Data inventaris berhasil diambil',
            'ringkasan' => [
                'jenis_bahan' => $bahan->count(),
                'menipis' => $bahan->where('status', '!=', 'Aman')->count(),
                'aset' => $aset->count(),
                'aset_perlu_perhatian' => $aset->where('kondisi', '!=', 'BAIK')->count(),
                'nilai_persediaan' => (float) $bahan->sum('nilai'),
                'pembelian_menunggu' => $pembelian->where('status', 'DIAJUKAN')->count(),
            ],
            'bahan' => $bahan,
            'aset' => $aset,
            'pembelian' => $pembelian,
            'riwayat' => $this->riwayat(),
        ]);
    }

    // ------------------------------------------------------------------ bahan

    public function simpanBahan(Request $request): JsonResponse
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_bahan' => ['nullable', 'string', 'max:50'],
            'warna' => ['nullable', 'string', 'max:50'],
            'satuan' => ['required', 'string', 'max:20'],
            'stok_awal' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:50'],
            'penting' => ['required', 'boolean'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $nama = trim($v['nama']);
        $warna = trim($v['warna'] ?? '');

        if (DB::table('bahan_baku')->where('nama', $nama)->where('warna', $warna)->exists()) {
            return response()->json(['message' => 'Bahan dengan nama dan warna yang sama sudah terdaftar.'], 422);
        }

        $data = [
            'nama' => $nama,
            'jenis_bahan' => $this->kosongJadiNull($v['jenis_bahan'] ?? null),
            'warna' => $warna,
            'satuan' => trim($v['satuan']),
            'stok_minimum' => $v['stok_minimum'],
            'lokasi' => trim($v['lokasi'] ?? ''),
            'penting' => (int) $v['penting'],
        ];

        try {
            $id = DB::transaction(function () use ($v, $data) {
                DB::statement('SET @id_pengguna = ?', [Auth::id()]);

                $id = DB::table('bahan_baku')->insertGetId($data);

                if ((float) $v['stok_awal'] > 0) {
                    DB::table('transaksi_bahan')->insert([
                        'bahan_id' => $id,
                        'jenis' => 'PENYESUAIAN',
                        'jumlah' => (float) $v['stok_awal'],
                        'keterangan' => mb_substr('Stok awal: ' . $v['alasan'], 0, 255),
                        'dicatat_oleh' => Auth::id(),
                    ]);
                }

                $this->catat(
                    'BAHAN', $id, $this->namaBahan($data['nama'], $data['warna']), 'Penambahan', null,
                    $this->metaBahan($data) . ' | Stok awal ' . $this->angka($v['stok_awal']) . ' ' . $data['satuan'],
                    $v['alasan']
                );

                return $id;
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json(['message' => 'Bahan ditambahkan.', 'data' => ['id' => $id]], 201);
    }

    public function ubahBahan(Request $request, int $id): JsonResponse
    {
        $b = DB::table('bahan_baku')->where('id', $id)->where('aktif', 1)->first();
        if (!$b) {
            return response()->json(['message' => 'Bahan tidak ditemukan.'], 404);
        }

        $v = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_bahan' => ['nullable', 'string', 'max:50'],
            'warna' => ['nullable', 'string', 'max:50'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:50'],
            'penting' => ['required', 'boolean'],
            'stok_fisik' => ['nullable', 'numeric', 'min:0'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $nama = trim($v['nama']);
        $warna = trim($v['warna'] ?? '');

        if (DB::table('bahan_baku')->where('nama', $nama)->where('warna', $warna)->where('id', '<>', $id)->exists()) {
            return response()->json(['message' => 'Bahan dengan nama dan warna yang sama sudah terdaftar.'], 422);
        }

        $baru = [
            'nama' => $nama,
            'jenis_bahan' => $this->kosongJadiNull($v['jenis_bahan'] ?? null),
            'warna' => $warna,
            'stok_minimum' => $v['stok_minimum'],
            'lokasi' => trim($v['lokasi'] ?? ''),
            'penting' => (int) $v['penting'],
        ];

        $lama = (array) $b;
        $sebelum = $this->metaBahan($lama);
        $sesudah = $this->metaBahan($baru + ['satuan' => $b->satuan]);
        $dataBerubah = $sebelum !== $sesudah;

        $stokSekarang = (float) DB::table('v_stok_bahan')->where('id', $id)->value('stok_tersedia');
        $stokBerubah = isset($v['stok_fisik']) && abs((float) $v['stok_fisik'] - $stokSekarang) >= 0.005;

        if (!$dataBerubah && !$stokBerubah) {
            return response()->json(['message' => 'Tidak ada perubahan yang disimpan.'], 422);
        }

        try {
            DB::transaction(function () use ($id, $b, $v, $baru, $sebelum, $sesudah, $dataBerubah, $stokBerubah) {
                DB::statement('SET @id_pengguna = ?', [Auth::id()]);

                if ($dataBerubah) {
                    DB::table('bahan_baku')->where('id', $id)->update($baru);
                    $this->catat(
                        'BAHAN', $id, $this->namaBahan($baru['nama'], $baru['warna']),
                        'Perubahan data', $sebelum, $sesudah, $v['alasan']
                    );
                }

                if ($stokBerubah) {
                    // selisih dihitung trigger, lalu otomatis menjadi transaksi OPNAME
                    DB::table('stok_opname')->insert([
                        'bahan_id' => $id,
                        'stok_fisik' => $v['stok_fisik'],
                        'keterangan' => $v['alasan'],
                        'dicatat_oleh' => Auth::id(),
                    ]);
                }
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json(['message' => 'Perubahan bahan disimpan.']);
    }

    public function nonaktifkanBahan(Request $request, int $id): JsonResponse
    {
        $v = $request->validate(['alasan' => ['required', 'string', 'max:255']]);

        $b = DB::table('bahan_baku')->where('id', $id)->where('aktif', 1)->first();
        if (!$b) {
            return response()->json(['message' => 'Bahan tidak ditemukan.'], 404);
        }

        $stok = (float) DB::table('v_stok_bahan')->where('id', $id)->value('stok_tersedia');
        if (abs($stok) >= 0.005) {
            return response()->json([
                'message' => 'Stok masih ' . $this->angka($stok) . ' ' . $b->satuan
                    . '. Ubah jumlah menjadi 0 lewat Edit (dengan alasan) sebelum menonaktifkan bahan.',
            ], 422);
        }

        $berjalan = DB::table('pembelian_item as i')
            ->join('pembelian as p', 'p.id', '=', 'i.pembelian_id')
            ->where('i.bahan_id', $id)
            ->whereIn('p.status', ['DIAJUKAN', 'DISETUJUI'])
            ->exists();
        if ($berjalan) {
            return response()->json(['message' => 'Masih ada pengajuan pembelian yang berjalan untuk bahan ini.'], 422);
        }

        try {
            DB::transaction(function () use ($id, $b, $v) {
                DB::statement('SET @id_pengguna = ?', [Auth::id()]);
                DB::table('bahan_baku')->where('id', $id)->update(['aktif' => 0]);
                $this->catat(
                    'BAHAN', $id, $this->namaBahan($b->nama, $b->warna), 'Penonaktifan',
                    $this->metaBahan((array) $b), 'Dinonaktifkan', $v['alasan']
                );
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json(['message' => 'Bahan dinonaktifkan. Riwayat stoknya tetap tersimpan.']);
    }

    // ------------------------------------------------------------------ aset

    public function simpanAset(Request $request): JsonResponse
    {
        $v = $this->validasiAset($request);

        $data = [
            'nama' => trim($v['nama']),
            'jumlah' => (int) $v['jumlah'],
            'satuan' => trim($v['satuan'] ?? '') ?: 'unit',
            'lokasi' => trim($v['lokasi'] ?? ''),
            'kondisi' => $v['kondisi'],
        ];

        $id = DB::transaction(function () use ($data, $v) {
            $id = DB::table('aset_tetap')->insertGetId($data);
            $this->catat('ASET', $id, $data['nama'], 'Penambahan', null, $this->metaAset($data), $v['alasan']);

            return $id;
        });

        return response()->json(['message' => 'Aset ditambahkan.', 'data' => ['id' => $id]], 201);
    }

    public function ubahAset(Request $request, int $id): JsonResponse
    {
        $a = DB::table('aset_tetap')->where('id', $id)->where('aktif', 1)->first();
        if (!$a) {
            return response()->json(['message' => 'Aset tidak ditemukan.'], 404);
        }

        $v = $this->validasiAset($request);

        $baru = [
            'nama' => trim($v['nama']),
            'jumlah' => (int) $v['jumlah'],
            'satuan' => trim($v['satuan'] ?? '') ?: 'unit',
            'lokasi' => trim($v['lokasi'] ?? ''),
            'kondisi' => $v['kondisi'],
        ];

        $sebelum = $this->metaAset((array) $a);
        $sesudah = $this->metaAset($baru);
        if ($sebelum === $sesudah) {
            return response()->json(['message' => 'Tidak ada perubahan yang disimpan.'], 422);
        }

        DB::transaction(function () use ($id, $baru, $sebelum, $sesudah, $v) {
            DB::table('aset_tetap')->where('id', $id)->update($baru);
            $this->catat('ASET', $id, $baru['nama'], 'Perubahan data', $sebelum, $sesudah, $v['alasan']);
        });

        return response()->json(['message' => 'Perubahan aset disimpan.']);
    }

    public function nonaktifkanAset(Request $request, int $id): JsonResponse
    {
        $v = $request->validate(['alasan' => ['required', 'string', 'max:255']]);

        $a = DB::table('aset_tetap')->where('id', $id)->where('aktif', 1)->first();
        if (!$a) {
            return response()->json(['message' => 'Aset tidak ditemukan.'], 404);
        }

        DB::transaction(function () use ($id, $a, $v) {
            DB::table('aset_tetap')->where('id', $id)->update(['aktif' => 0]);
            $this->catat('ASET', $id, $a->nama, 'Penonaktifan', $this->metaAset((array) $a), 'Dinonaktifkan', $v['alasan']);
        });

        return response()->json(['message' => 'Aset dinonaktifkan.']);
    }

    // ------------------------------------------------------------------ bantu

    private function validasiAset(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jumlah' => ['required', 'integer', 'min:0', 'max:100000'],
            'satuan' => ['nullable', 'string', 'max:20'],
            'lokasi' => ['nullable', 'string', 'max:100'],
            'kondisi' => ['required', 'in:BAIK,PERLU_SERVIS,RUSAK'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);
    }

    private function pembelian()
    {
        $pb = DB::table('pembelian as p')
            ->leftJoin('supplier as s', 's.id', '=', 'p.supplier_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'p.diajukan_oleh')
            ->orderByDesc('p.id')
            ->limit(100)
            ->get(['p.id', 'p.tanggal', 'p.keterangan', 'p.status', 's.nama as supplier', 'u.nama as pengaju']);

        $item = DB::table('pembelian_item as i')
            ->join('bahan_baku as b', 'b.id', '=', 'i.bahan_id')
            ->whereIn('i.pembelian_id', $pb->pluck('id'))
            ->get(['i.pembelian_id', 'i.jumlah', 'b.nama', 'b.warna', 'b.satuan'])
            ->groupBy('pembelian_id');

        return $pb->map(function ($p) use ($item) {
            $baris = $item->get($p->id, collect());

            return [
                'id' => (int) $p->id,
                'kode' => 'PB-' . substr((string) $p->tanggal, 0, 4) . '-' . str_pad((string) $p->id, 3, '0', STR_PAD_LEFT),
                'status' => $p->status,
                'supplier' => $p->supplier,
                'pengaju' => $p->pengaju,
                'keterangan' => $p->keterangan,
                'bahan' => $baris->map(fn ($i) => $this->namaBahan($i->nama, $i->warna))->implode(', '),
                'jumlah' => $baris->map(fn ($i) => $this->angka($i->jumlah) . ' ' . $i->satuan)->implode(', '),
            ];
        })->values();
    }

    /** Pergerakan stok (transaksi_bahan) digabung dengan catatan perubahan data (riwayat_inventaris). */
    private function riwayat()
    {
        $gerak = collect(DB::select(
            "SELECT x.* FROM (
                SELECT t.id, t.tanggal AS waktu, t.jenis, t.jumlah, t.bahan_id, b.nama, b.warna, b.satuan,
                       COALESCE(NULLIF(TRIM(so.keterangan), ''), NULLIF(TRIM(t.keterangan), '')) AS alasan,
                       p.nama AS pengguna,
                       SUM(t.jumlah) OVER (PARTITION BY t.bahan_id ORDER BY t.id) AS sesudah
                FROM transaksi_bahan t
                JOIN bahan_baku b ON b.id = t.bahan_id
                LEFT JOIN stok_opname so ON so.id = t.stok_opname_id
                LEFT JOIN pengguna p ON p.id = t.dicatat_oleh
             ) x ORDER BY x.id DESC LIMIT 100"
        ))->map(fn ($r) => [
            'waktu' => (string) $r->waktu,
            'item' => $this->kodeBahan((int) $r->bahan_id) . ' - ' . $this->namaBahan($r->nama, $r->warna),
            'aktivitas' => self::AKTIVITAS_STOK[$r->jenis] ?? $r->jenis,
            'sebelum' => $this->angka((float) $r->sesudah - (float) $r->jumlah) . ' ' . $r->satuan,
            'sesudah' => $this->angka($r->sesudah) . ' ' . $r->satuan,
            'alasan' => $r->alasan ?: (self::ALASAN_STOK[$r->jenis] ?? '-'),
            'pengguna' => $r->pengguna ?: 'Sistem',
        ]);

        $data = DB::table('riwayat_inventaris as r')
            ->leftJoin('pengguna as u', 'u.id', '=', 'r.dicatat_oleh')
            ->orderByDesc('r.id')
            ->limit(100)
            ->get(['r.*', 'u.nama as pengguna'])
            ->map(fn ($r) => [
                'waktu' => (string) $r->waktu,
                'item' => ($r->jenis === 'BAHAN' ? $this->kodeBahan((int) $r->item_id) : $this->kodeAset((int) $r->item_id))
                    . ' - ' . $r->item_nama,
                'aktivitas' => $r->aktivitas,
                'sebelum' => $r->sebelum ?: '-',
                'sesudah' => $r->sesudah ?: '-',
                'alasan' => $r->alasan,
                'pengguna' => $r->pengguna ?: 'Sistem',
            ]);

        return $gerak->concat($data)->sortByDesc('waktu')->values()->take(100)->values();
    }

    private function catat(string $jenis, int $id, string $nama, string $aktivitas, ?string $sebelum, ?string $sesudah, string $alasan): void
    {
        DB::table('riwayat_inventaris')->insert([
            'jenis' => $jenis,
            'item_id' => $id,
            'item_nama' => mb_substr($nama, 0, 160),
            'aktivitas' => $aktivitas,
            'sebelum' => $sebelum === null ? null : mb_substr($sebelum, 0, 255),
            'sesudah' => $sesudah === null ? null : mb_substr($sesudah, 0, 255),
            'alasan' => mb_substr($alasan, 0, 255),
            'dicatat_oleh' => Auth::id(),
        ]);
    }

    private function metaBahan(array $b): string
    {
        return $this->namaBahan($b['nama'], $b['warna'] ?? '')
            . ' | ' . (($b['jenis_bahan'] ?? '') !== '' && $b['jenis_bahan'] !== null ? $b['jenis_bahan'] : '-')
            . ' | Minimum ' . $this->angka($b['stok_minimum']) . ' ' . $b['satuan']
            . ' | ' . (($b['lokasi'] ?? '') !== '' && $b['lokasi'] !== null ? $b['lokasi'] : '-')
            . ' | ' . ((int) ($b['penting'] ?? 0) === 1 ? 'Penting' : 'Tidak prioritas');
    }

    private function metaAset(array $a): string
    {
        return $this->angka($a['jumlah']) . ' ' . $a['satuan']
            . ' | ' . (($a['lokasi'] ?? '') !== '' ? $a['lokasi'] : '-')
            . ' | ' . (self::KONDISI[$a['kondisi']] ?? $a['kondisi']);
    }

    private function namaBahan(?string $nama, ?string $warna): string
    {
        return trim(($nama ?? '') . ' ' . ($warna ?? ''));
    }

    private function kodeBahan(int $id): string
    {
        return 'BHN-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    private function kodeAset(int $id): string
    {
        return 'AST-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    private function kosongJadiNull(?string $nilai): ?string
    {
        $nilai = trim((string) $nilai);

        return $nilai === '' ? null : $nilai;
    }

    private function angka($nilai): string
    {
        return rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',');
    }
}
