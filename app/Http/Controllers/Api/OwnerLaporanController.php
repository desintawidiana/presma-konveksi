<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\TanganiGalatDb;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Keuangan dan laporan untuk Owner. Semua angka dibaca dari database.
 *
 * Definisi (mengikuti database):
 *  - Pemasukan     : pembayaran order yang LUNAS dan Selesai (v_laporan_pemasukan)
 *  - Uang diterima : semua pembayaran yang masuk (tabel pembayaran) = uang masuk di arus kas
 *  - Pengeluaran   : v_pengeluaran (pembelian DITERIMA + pengeluaran_lain)
 *  - Penjualan     : nilai order (jumlah x harga satuan) yang dikonfirmasi pada bulan itu,
 *                    dikelompokkan per CS pemegang order (pesanan.ditangani_oleh, awalnya CS yang mengonfirmasi)
 */
class OwnerLaporanController extends Controller
{
    use TanganiGalatDb;

    private const KATEGORI = ['PRODUKSI', 'VENDOR', 'OPERASIONAL', 'GAJI', 'LAINNYA'];

    public function keuangan(Request $request)
    {
        $v = $request->validate([
            'bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'rentang' => ['nullable', 'integer', 'in:3,6,12'],
        ]);
        $bulan = $v['bulan'] ?? now()->format('Y-m');
        $rentang = (int) ($v['rentang'] ?? 6);
        $mulai = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->subMonths($rentang - 1);

        // Arus kas bulanan (uang masuk dari pembayaran, uang keluar dari v_pengeluaran)
        $kas = DB::table('v_arus_kas_bulanan')
            ->whereBetween('bulan', [$mulai->format('Y-m'), $bulan])->get()->keyBy('bulan');
        $arusKas = [];
        for ($i = 0; $i < $rentang; $i++) {
            $b = $mulai->copy()->addMonths($i)->format('Y-m');
            $arusKas[] = [
                'bulan' => $b,
                'masuk' => (float) ($kas[$b]->uang_masuk ?? 0),
                'keluar' => (float) ($kas[$b]->uang_keluar ?? 0),
            ];
        }

        $pemasukan = (float) DB::table('v_laporan_pemasukan')
            ->whereRaw("DATE_FORMAT(tanggal_transaksi, '%Y-%m') = ?", [$bulan])->sum('total_pembayaran');
        $diterima = (float) DB::table('pembayaran')
            ->whereRaw("DATE_FORMAT(tanggal_bayar, '%Y-%m') = ?", [$bulan])->sum('jumlah');
        $pengeluaran = (float) DB::table('v_pengeluaran')
            ->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$bulan])->sum('jumlah');
        $belumLunas = DB::table('v_order')->whereNotNull('nomor_invoice')->where('status_order', '<>', 'BATAL')->where('kekurangan', '>', 0);

        return response()->json([
            'message' => 'Data keuangan berhasil diambil',
            'ringkasan' => [
                'bulan' => $bulan,
                'pemasukan' => $pemasukan,
                'uang_diterima' => $diterima,
                'pengeluaran' => $pengeluaran,
                'saldo_kas' => $diterima - $pengeluaran,
                'piutang' => (float) (clone $belumLunas)->sum('kekurangan'),
                'invoice_belum_lunas' => (clone $belumLunas)->count(),
            ],
            'arus_kas' => $arusKas,
            'transaksi' => $this->daftarTransaksi(),
            'kategori' => self::KATEGORI,
        ]);
    }

    /** Catat pengeluaran di luar pembelian bahan (operasional, gaji, vendor, dan lain-lain). */
    public function catatPengeluaran(Request $request)
    {
        $v = $request->validate([
            'tanggal' => ['required', 'date'],
            'kategori' => ['required', Rule::in(self::KATEGORI)],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'keterangan' => ['required', 'string', 'max:255'],
        ]);

        try {
            $id = DB::table('pengeluaran_lain')->insertGetId($v + ['dicatat_oleh' => Auth::id()]);
        } catch (QueryException $e) {
            return $this->galatDb($e);
        }

        return response()->json([
            'message' => 'Pengeluaran berhasil dicatat',
            'data' => DB::table('pengeluaran_lain')->find($id),
        ], 201);
    }

    public function laporan(Request $request)
    {
        $v = $request->validate(['bulan' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $bulan = $v['bulan'] ?? now()->format('Y-m');
        $awal6 = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->subMonths(5)->format('Y-m');

        // Penjualan: order yang dikonfirmasi pada bulan itu (bukan BATAL), per CS pengonfirmasi
        $penjualan = $this->konfirmasi()
            ->whereRaw("DATE_FORMAT(r.waktu, '%Y-%m') = ?", [$bulan])
            ->get(['r.waktu', 'o.no', 'o.kode_order', 'o.customer', 'o.instansi', 'o.jenis_order', 'o.jumlah',
                'o.total_pembayaran', 'o.kekurangan', 'u.nama as cs']);

        $perCs = $penjualan->groupBy(fn ($p) => $p->cs ?? 'Tidak diketahui')->map(fn (Collection $g, $nama) => [
            'nama' => $nama,
            'order' => $g->count(),
            'pcs' => (int) $g->sum('jumlah'),
            'nilai' => (float) $g->sum('total_pembayaran'),
        ])->sortByDesc('nilai')->values();

        $pcsRows = $this->konfirmasi()
            ->whereRaw("DATE_FORMAT(r.waktu, '%Y-%m') BETWEEN ? AND ?", [$awal6, $bulan])
            ->selectRaw("DATE_FORMAT(r.waktu, '%Y-%m') AS bln, SUM(o.jumlah) AS pcs")
            ->groupBy('bln')->pluck('pcs', 'bln');
        $pcsBulanan = [];
        for ($i = 0; $i < 6; $i++) {
            $b = Carbon::createFromFormat('Y-m-d', $awal6 . '-01')->addMonths($i)->format('Y-m');
            $pcsBulanan[] = ['bulan' => $b, 'pcs' => (int) ($pcsRows[$b] ?? 0)];
        }

        $kegiatan = collect()
            ->concat($this->kegiatanPenjualan($penjualan))
            ->concat($this->kegiatanPembelian($bulan, $nilaiPembelian, $jumlahPembelian))
            ->concat($this->kegiatanStok($bulan))
            ->concat($this->kegiatanProduksi($bulan))
            ->concat($this->kegiatanKeuangan($bulan))
            ->sortByDesc('tanggal')->values();

        $selesai = DB::table('riwayat_tahap')->where('tahap_baru', 'Selesai')
            ->whereRaw("DATE_FORMAT(waktu, '%Y-%m') = ?", [$bulan])->distinct()->count('pesanan_id');

        return response()->json([
            'message' => 'Laporan berhasil diambil',
            'bulan' => $bulan,
            'metrik' => [
                'penjualan' => (float) $penjualan->sum('total_pembayaran'),
                'pesanan' => $penjualan->count(),
                'pembelian' => $nilaiPembelian,
                'produksi_selesai' => $selesai,
            ],
            'per_cs' => $perCs,
            'ringkasan_kegiatan' => [
                'pembelian' => $jumlahPembelian,
                'stok' => $kegiatan->where('kegiatan', 'Stok')->count(),
                'produksi_selesai' => $selesai,
            ],
            'pcs_bulanan' => $pcsBulanan,
            'kegiatan' => $kegiatan->take(500)->values(),
        ]);
    }

    /** Konfirmasi order terakhir per pesanan (kapan dikonfirmasi) dan CS pemegangnya. */
    private function konfirmasi()
    {
        $terakhir = DB::table('riwayat_perubahan')->selectRaw('MAX(id) AS mid')
            ->where('nama_tabel', 'pesanan')->where('kolom', 'status_order')
            ->where('nilai_baru', 'DIKONFIRMASI')->groupBy('id_data');

        return DB::table('riwayat_perubahan as r')
            ->joinSub($terakhir, 'm', 'm.mid', '=', 'r.id')
            ->join('v_order as o', 'o.no', '=', 'r.id_data')
            ->join('pesanan as ps', 'ps.id', '=', 'r.id_data')
            // pemegang order (bisa dipindahkan Owner); jika kosong pakai pengonfirmasi
            ->leftJoin('pengguna as u', fn ($j) => $j->whereRaw('u.id = COALESCE(ps.ditangani_oleh, r.diubah_oleh)'))
            ->where('o.status_order', '<>', 'BATAL');
    }

    private function kegiatanPenjualan(Collection $penjualan): Collection
    {
        return $penjualan->map(fn ($p) => [
            'tanggal' => substr((string) $p->waktu, 0, 10),
            'kegiatan' => 'Penjualan',
            'petugas' => $p->cs ?? 'Tidak diketahui',
            'mitra' => $p->customer . ($p->instansi ? ' · ' . $p->instansi : ''),
            'nama' => $p->jenis_order . ' (' . $p->kode_order . ')',
            'jumlah' => $this->angka($p->jumlah) . ' pcs',
            'nilai' => (float) $p->total_pembayaran,
            'arus' => 'Nonkeuangan', // nilai order; uang masuk dicatat pada baris Keuangan
            'kode_order' => $p->kode_order,
            'customer' => $p->customer,
            'instansi' => $p->instansi,
            'produk' => $p->jenis_order,
            'pcs' => (int) $p->jumlah,
            'piutang' => (float) $p->kekurangan,
        ]);
    }

    private function kegiatanPembelian(string $bulan, &$nilai, &$jumlah): Collection
    {
        $pb = DB::table('v_pembelian as v')
            ->leftJoin('pembelian as p', 'p.id', '=', 'v.id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'p.diajukan_oleh')
            ->where('v.status', 'DITERIMA')
            ->whereRaw("DATE_FORMAT(v.tanggal_diterima, '%Y-%m') = ?", [$bulan])
            ->get(['v.id', 'v.tanggal_diterima', 'v.supplier', 'v.total_pembelian', 'u.nama as petugas']);

        $nilai = (float) $pb->sum('total_pembelian');
        $jumlah = $pb->count();
        if ($pb->isEmpty()) {
            return collect();
        }

        $item = DB::table('pembelian_item as i')->join('bahan_baku as b', 'b.id', '=', 'i.bahan_id')
            ->whereIn('i.pembelian_id', $pb->pluck('id'))
            ->get(['i.pembelian_id', 'i.jumlah', 'i.jumlah_diterima', 'b.nama', 'b.warna', 'b.satuan'])
            ->groupBy('pembelian_id');

        return $pb->map(function ($p) use ($item) {
            $baris = $item->get($p->id, collect());

            return [
                'tanggal' => (string) $p->tanggal_diterima,
                'kegiatan' => 'Pembelian',
                'petugas' => $p->petugas ?? '-',
                'mitra' => $p->supplier ?? '-',
                'nama' => $baris->map(fn ($i) => trim($i->nama . ' ' . $i->warna))->implode(', '),
                'jumlah' => $baris->map(fn ($i) => $this->angka($i->jumlah_diterima ?? $i->jumlah) . ' ' . $i->satuan)->implode(', '),
                'nilai' => (float) $p->total_pembelian,
                'arus' => 'Pengeluaran',
            ];
        });
    }

    /** Pemakaian bahan, opname, dan penyesuaian (barang masuk dari pembelian sudah tercatat di Pembelian). */
    private function kegiatanStok(string $bulan): Collection
    {
        $label = ['PEMAKAIAN_WO' => 'Pemakaian', 'KELUAR' => 'Pengeluaran', 'OPNAME' => 'Stok opname',
            'PENYESUAIAN' => 'Penyesuaian', 'MASUK' => 'Barang masuk'];

        return DB::table('transaksi_bahan as t')
            ->join('bahan_baku as b', 'b.id', '=', 't.bahan_id')
            ->leftJoin('work_order as w', 'w.id', '=', 't.work_order_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 't.dicatat_oleh')
            ->whereRaw("DATE_FORMAT(t.tanggal, '%Y-%m') = ?", [$bulan])
            ->whereNull('t.pembelian_item_id')
            ->orderByDesc('t.id')
            ->get(['t.tanggal', 't.jenis', 't.jumlah', 'b.nama', 'b.warna', 'b.satuan', 'w.nomor_wo', 'u.nama as petugas'])
            ->map(fn ($t) => [
                'tanggal' => substr((string) $t->tanggal, 0, 10),
                'kegiatan' => 'Stok',
                'petugas' => $t->petugas ?? '-',
                'mitra' => $t->nomor_wo ?? 'Gudang',
                'nama' => ($label[$t->jenis] ?? $t->jenis) . ' ' . trim($t->nama . ' ' . $t->warna),
                'jumlah' => ((float) $t->jumlah > 0 ? '+' : '') . $this->angka($t->jumlah) . ' ' . $t->satuan,
                'nilai' => 0.0,
                'arus' => 'Nonkeuangan',
            ]);
    }

    /** Setiap perubahan tahap produksi, dengan penanggung jawab yang dicatat. */
    private function kegiatanProduksi(string $bulan): Collection
    {
        return DB::table('riwayat_tahap as r')
            ->join('v_order as o', 'o.no', '=', 'r.pesanan_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'r.diubah_oleh')
            ->whereRaw("DATE_FORMAT(r.waktu, '%Y-%m') = ?", [$bulan])
            ->orderByDesc('r.id')
            ->get(['r.waktu', 'r.tahap_sebelumnya', 'r.tahap_baru', 'r.penanggung_jawab', 'o.customer', 'o.jenis_order',
                'o.jumlah', 'o.kode_order', 'u.nama as petugas'])
            ->map(fn ($r) => [
                'tanggal' => substr((string) $r->waktu, 0, 10),
                'kegiatan' => 'Produksi',
                'petugas' => $r->penanggung_jawab ?: ($r->petugas ?? '-'),
                'mitra' => $r->customer,
                'nama' => $r->tahap_sebelumnya . ' → ' . $r->tahap_baru . ' · ' . $r->jenis_order . ' (' . $r->kode_order . ')',
                'jumlah' => $this->angka($r->jumlah) . ' pcs',
                'nilai' => 0.0,
                'arus' => 'Nonkeuangan',
                'kode_order' => $r->kode_order,
                'customer' => $r->customer,
                'produk' => $r->jenis_order,
                'pcs' => (int) $r->jumlah,
                'tahap_sebelumnya' => $r->tahap_sebelumnya,
                'tahap_baru' => $r->tahap_baru,
            ]);
    }

    /** Uang masuk dari pembayaran order dan pengeluaran di luar pembelian bahan. */
    private function kegiatanKeuangan(string $bulan): Collection
    {
        $masuk = DB::table('pembayaran as p')
            ->join('v_order as o', 'o.no', '=', 'p.pesanan_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'p.dicatat_oleh')
            ->whereRaw("DATE_FORMAT(p.tanggal_bayar, '%Y-%m') = ?", [$bulan])
            ->get(['p.tanggal_bayar', 'p.jenis', 'p.jumlah', 'o.customer', 'o.kode_order', 'u.nama as petugas'])
            ->map(fn ($p) => [
                'tanggal' => (string) $p->tanggal_bayar,
                'kegiatan' => 'Keuangan',
                'petugas' => $p->petugas ?? '-',
                'mitra' => $p->customer,
                'nama' => 'Pembayaran ' . ($p->jenis === 'DP' ? 'DP' : 'pelunasan') . ' order ' . $p->kode_order,
                'jumlah' => '1 transaksi',
                'nilai' => (float) $p->jumlah,
                'arus' => 'Pemasukan',
            ]);

        $keluar = DB::table('pengeluaran_lain as l')
            ->leftJoin('pengguna as u', 'u.id', '=', 'l.dicatat_oleh')
            ->whereRaw("DATE_FORMAT(l.tanggal, '%Y-%m') = ?", [$bulan])
            ->get(['l.tanggal', 'l.kategori', 'l.jumlah', 'l.keterangan', 'u.nama as petugas'])
            ->map(fn ($l) => [
                'tanggal' => (string) $l->tanggal,
                'kegiatan' => 'Keuangan',
                'petugas' => $l->petugas ?? '-',
                'mitra' => ucfirst(strtolower($l->kategori)),
                'nama' => $l->keterangan ?? 'Pengeluaran',
                'jumlah' => '1 transaksi',
                'nilai' => (float) $l->jumlah,
                'arus' => 'Pengeluaran',
            ]);

        return $masuk->concat($keluar);
    }

    /** Riwayat uang masuk, pengeluaran, dan piutang untuk tabel Keuangan. */
    private function daftarTransaksi(): Collection
    {
        $masuk = DB::table('pembayaran as p')
            ->join('v_order as o', 'o.no', '=', 'p.pesanan_id')
            ->leftJoin('invoice as i', 'i.pesanan_id', '=', 'p.pesanan_id')
            ->orderByDesc('p.tanggal_bayar')->orderByDesc('p.id')->limit(200)
            ->get(['p.jenis', 'p.jumlah', 'p.tanggal_bayar', 'p.metode', 'o.kode_order', 'o.customer', 'o.jenis_order',
                'o.status_order', 'i.nomor_invoice'])
            ->map(fn ($p) => [
                'tanggal' => (string) $p->tanggal_bayar,
                'keterangan' => ($p->jenis === 'DP' ? 'DP ' : 'Pelunasan ') . $p->jenis_order . ' ' . $p->customer,
                'referensi' => $p->nomor_invoice ?: $p->kode_order,
                'kategori' => 'Pembayaran Order',
                'metode' => ucfirst(strtolower($p->metode)),
                'jumlah' => (float) $p->jumlah,
                'state' => 'masuk',
                'status' => $p->status_order === 'BATAL' ? 'Order dibatalkan' : 'Tercatat',
            ]);

        $keluar = DB::table('v_pengeluaran')->orderByDesc('tanggal')->limit(200)->get()
            ->map(fn ($k) => [
                'tanggal' => (string) $k->tanggal,
                'keterangan' => $k->keterangan,
                'referensi' => $k->referensi,
                'kategori' => $k->jenis_transaksi === 'PEMBELIAN_BAHAN' ? 'Bahan Baku' : ucfirst(strtolower($k->jenis_transaksi)),
                'metode' => '—',
                'jumlah' => (float) $k->jumlah,
                'state' => 'keluar',
                'status' => 'Tercatat',
            ]);

        $piutang = DB::table('v_order as o')
            ->join('invoice as i', 'i.pesanan_id', '=', 'o.no')
            ->where('o.status_order', '<>', 'BATAL')->where('o.kekurangan', '>', 0)
            ->orderBy('i.tanggal_invoice')
            ->get(['o.kode_order', 'o.customer', 'o.jenis_order', 'o.kekurangan', 'o.nomor_invoice', 'i.tanggal_invoice'])
            ->map(fn ($o) => [
                'tanggal' => (string) $o->tanggal_invoice,
                'keterangan' => 'Sisa pembayaran ' . $o->jenis_order . ' ' . $o->customer,
                'referensi' => $o->nomor_invoice ?: $o->kode_order,
                'kategori' => 'Piutang',
                'metode' => '—',
                'jumlah' => (float) $o->kekurangan,
                'state' => 'piutang',
                'status' => 'Menunggu',
            ]);

        return $masuk->concat($keluar)->concat($piutang)->sortByDesc('tanggal')->take(300)->values();
    }

    private function angka($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }
}
