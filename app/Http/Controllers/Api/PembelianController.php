<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\TanganiGalatDb;
use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Alur status (dijaga trigger di database): DIAJUKAN > DISETUJUI > DITERIMA (atau DITOLAK).
 *  - PRODUKSI : mengajukan pembelian dan mencatat penerimaan barang
 *  - OWNER    : menyetujui / menolak pengajuan
 * Stok bertambah otomatis oleh trigger saat status menjadi DITERIMA, dan
 * pengeluaran di laporan (v_pengeluaran) dihitung pada saat yang sama.
 */
class PembelianController extends Controller
{
    use TanganiGalatDb;

    /** Kategori penggunaan bahan (sama dengan ENUM di database, lihat perubahan/006). */
    private const KATEGORI = ['PERSIAPAN', 'CUTTING', 'JAHIT', 'BORDIR', 'SABLON', 'FINISHING', 'QC', 'PACKING', 'UMUM'];

    /** Kategori yang menampilkan semua bahan, jadi tidak perlu dipetakan per bahan. */
    private const KATEGORI_SEMUA = ['UMUM', 'PERSIAPAN'];

    public function index()
    {
        $pembelian = DB::table('v_pembelian as v')
            ->join('pembelian as p', 'p.id', '=', 'v.id')
            ->leftJoin('v_order as o', 'o.no', '=', 'v.pesanan_id')
            ->orderByDesc('v.id')
            ->get(['v.*', 'p.keterangan', 'o.kode_order']);

        $item = DB::table('pembelian_item as i')
            ->join('bahan_baku as b', 'b.id', '=', 'i.bahan_id')
            ->whereIn('i.pembelian_id', $pembelian->pluck('id'))
            ->get(['i.*', 'b.nama as bahan', 'b.warna', 'b.satuan'])
            ->groupBy('pembelian_id');

        $data = $pembelian->map(function ($p) use ($item) {
            $p->item = $item->get($p->id, collect())->values();

            return $p;
        });

        return response()->json([
            'message' => 'Data pembelian berhasil diambil',
            'ringkasan' => [
                'diajukan' => $pembelian->where('status', 'DIAJUKAN')->count(),
                'menunggu_penerimaan' => $pembelian->where('status', 'DISETUJUI')->count(),
                'diterima' => $pembelian->where('status', 'DITERIMA')->count(),
                'total_diterima' => (float) $pembelian->where('status', 'DITERIMA')->sum('total_pembelian'),
            ],
            'data' => $data,
        ]);
    }

    /** Daftar bahan + supplier untuk form. */
    public function opsi()
    {
        $peta = DB::table('bahan_kategori')->get()->groupBy('bahan_id')
            ->map(fn ($r) => $r->pluck('kategori')->values());
        $bahan = DB::table('v_stok_bahan')->orderBy('nama')
            ->get(['id', 'nama', 'warna', 'satuan', 'stok_tersedia', 'stok_minimum'])
            ->map(function ($b) use ($peta) {
                $b->kategori = $peta->get($b->id, collect())->values();

                return $b;
            });

        return response()->json([
            'bahan' => $bahan,
            'supplier' => DB::table('supplier')->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    /**
     * Ajukan pembelian. Nama supplier yang belum ada dibuat otomatis, begitu
     * juga bahan baru (item tanpa bahan_id tapi dengan bahan_nama).
     * Form mengirim harga TOTAL; database menyimpan harga satuan.
     */
    public function store(Request $request)
    {
        $v = $request->validate([
            'tanggal' => ['required', 'date'],
            'supplier_nama' => ['required', 'string', 'max:150'],
            'pesanan_id' => ['nullable', 'integer', 'exists:pesanan,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'item' => ['required', 'array', 'min:1'],
            'item.*.bahan_id' => ['nullable', 'integer', 'exists:bahan_baku,id'],
            'item.*.bahan_nama' => ['nullable', 'string', 'max:100', 'required_without:item.*.bahan_id'],
            'item.*.satuan' => ['nullable', 'string', 'max:20'],
            'item.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'item.*.harga_total' => ['required', 'numeric', 'min:0'],
            'item.*.kategori_penggunaan' => ['nullable', Rule::in(self::KATEGORI)],
        ]);

        try {
            $id = DB::transaction(function () use ($v) {
                $nama = trim($v['supplier_nama']);
                $supplierId = DB::table('supplier')->where('nama', $nama)->value('id')
                    ?? DB::table('supplier')->insertGetId(['nama' => $nama]);

                $id = DB::table('pembelian')->insertGetId([
                    'supplier_id' => $supplierId,
                    'pesanan_id' => $v['pesanan_id'] ?? null,
                    'tanggal' => $v['tanggal'],
                    'keterangan' => $v['keterangan'] ?? null,
                    'diajukan_oleh' => Auth::id(),
                ]);

                foreach ($v['item'] as $it) {
                    $bahanId = $it['bahan_id'] ?? null;
                    if (!$bahanId) {
                        $namaBahan = trim($it['bahan_nama']);
                        $bahanId = DB::table('bahan_baku')->where('nama', $namaBahan)->where('warna', '')->value('id')
                            ?? DB::table('bahan_baku')->insertGetId([
                                'nama' => $namaBahan,
                                'satuan' => $it['satuan'] ?: 'pcs',
                            ]);
                    }

                    $kategori = $it['kategori_penggunaan'] ?? null;

                    DB::table('pembelian_item')->insert([
                        'pembelian_id' => $id,
                        'bahan_id' => $bahanId,
                        'jumlah' => $it['jumlah'],
                        'harga_satuan' => round((float) $it['harga_total'] / (float) $it['jumlah'], 4),
                        'kategori_penggunaan' => $kategori,
                    ]);

                    // Bahan otomatis boleh dipilih di kategori ini pada daftar bahan berikutnya.
                    if ($kategori && !in_array($kategori, self::KATEGORI_SEMUA, true)) {
                        DB::table('bahan_kategori')->insertOrIgnore(['bahan_id' => $bahanId, 'kategori' => $kategori]);
                    }
                }

                return $id;
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Pengajuan pembelian berhasil dibuat',
            'data' => DB::table('v_pembelian')->where('id', $id)->first(),
        ], 201);
    }

    /** Owner menyetujui pengajuan. */
    public function setujui(int $id)
    {
        return $this->ubahStatus($id, 'DISETUJUI', 'Pembelian disetujui');
    }

    /** Owner menolak pengajuan (final). */
    public function tolak(int $id)
    {
        return $this->ubahStatus($id, 'DITOLAK', 'Pembelian ditolak');
    }

    /**
     * Catat penerimaan (DISETUJUI -> DITERIMA). jumlah_diterima per item
     * opsional; jika kosong dianggap diterima penuh. Trigger membuat transaksi
     * MASUK, jadi stok bertambah tepat satu kali.
     */
    public function terima(Request $request, int $id)
    {
        $v = $request->validate([
            'item' => ['nullable', 'array'],
            'item.*.id' => ['required_with:item', 'integer'],
            'item.*.jumlah_diterima' => ['required_with:item', 'numeric', 'min:0'],
        ]);

        if (!DB::table('pembelian')->where('id', $id)->exists()) {
            return response()->json(['message' => 'Pembelian tidak ditemukan.'], 404);
        }

        try {
            DB::transaction(function () use ($id, $v) {
                // trigger memakai @id_pengguna untuk mencatat siapa yang bertindak
                DB::statement('SET @id_pengguna = ?', [Auth::id()]);

                foreach ($v['item'] ?? [] as $it) {
                    DB::table('pembelian_item')
                        ->where('id', $it['id'])->where('pembelian_id', $id)
                        ->update(['jumlah_diterima' => $it['jumlah_diterima']]);
                }
                DB::table('pembelian')->where('id', $id)->update(['status' => 'DITERIMA']);
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Penerimaan tercatat, stok bertambah',
            'data' => DB::table('v_pembelian')->where('id', $id)->first(),
        ]);
    }

    private function ubahStatus(int $id, string $status, string $pesan)
    {
        if (!DB::table('pembelian')->where('id', $id)->exists()) {
            return response()->json(['message' => 'Pembelian tidak ditemukan.'], 404);
        }

        try {
            DB::transaction(function () use ($id, $status) {
                DB::statement('SET @id_pengguna = ?', [Auth::id()]);
                DB::table('pembelian')->where('id', $id)->update(['status' => $status]);
            });
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => $pesan,
            'data' => DB::table('v_pembelian')->where('id', $id)->first(),
        ]);
    }
}
