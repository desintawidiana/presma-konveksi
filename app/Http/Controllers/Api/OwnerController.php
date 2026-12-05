<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * Data ringkasan untuk halaman Owner (dashboard dan monitoring produksi).
 * Semua angka dibaca dari view/tabel database, tidak ada data tulisan tangan.
 *
 * Catatan keuangan (mengikuti definisi di database):
 *  - pemasukan   : pembayaran dari order yang sudah LUNAS dan Selesai (v_laporan_pemasukan)
 *  - uang diterima: semua pembayaran yang masuk pada bulan itu (tabel pembayaran)
 *  - pengeluaran : v_pengeluaran (pembelian DITERIMA + pengeluaran lain)
 */
class OwnerController extends Controller
{
    private const TAHAP_JAHIT = 'Jahit/Bordir/Sablon';

    public function dashboard()
    {
        $bulan = now()->format('Y-m');
        $batas = now()->addDays(3)->toDateString();

        $aktif = DB::table('v_order')->whereIn('status_order', ['BARU', 'DIKONFIRMASI'])
            ->where('tahap_saat_ini', '<>', 'Selesai')->count();
        $baru = DB::table('v_order')->where('status_order', 'BARU')->count();
        $dalamProduksi = DB::table('v_antrian_produksi')->count();
        $mendekati = DB::table('v_order')->where('status_order', '<>', 'BATAL')
            ->where('tahap_saat_ini', '<>', 'Selesai')->whereNotNull('deadline')
            ->where('deadline', '<=', $batas)->count();
        $menungguQc = DB::table('v_order')->where('status_order', '<>', 'BATAL')->where('tahap_saat_ini', 'QC')->count();
        $selesai = DB::table('v_order')->where('status_order', '<>', 'BATAL')->where('tahap_saat_ini', 'Selesai')->count();

        // Stok bahan penting yang menipis atau habis (kolom bahan_baku.penting)
        $stok = DB::table('v_stok_bahan as v')->join('bahan_baku as b', 'b.id', '=', 'v.id')
            ->where('b.penting', 1)->where('v.menipis', 1)->pluck('v.stok_tersedia');
        $stokHabis = $stok->filter(fn ($s) => (float) $s <= 0)->count();

        // Keuangan bulan berjalan
        $pemasukan = (float) DB::table('v_laporan_pemasukan')
            ->whereRaw("DATE_FORMAT(tanggal_transaksi, '%Y-%m') = ?", [$bulan])->sum('total_pembayaran');
        $diterima = (float) DB::table('pembayaran')
            ->whereRaw("DATE_FORMAT(tanggal_bayar, '%Y-%m') = ?", [$bulan])->sum('jumlah');
        $pengeluaran = (float) DB::table('v_pengeluaran')
            ->whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$bulan])->sum('jumlah');
        $piutang = (float) DB::table('v_order')->whereNotNull('nomor_invoice')->where('status_order', '<>', 'BATAL')
            ->where('kekurangan', '>', 0)->sum('kekurangan');
        $target = DB::table('target_bulanan')->where('bulan', $bulan)->value('target_pemasukan');

        // Order yang perlu dipantau (deadline terdekat)
        $orders = DB::table('v_order')->where('status_order', '<>', 'BATAL')->where('tahap_saat_ini', '<>', 'Selesai')
            ->orderByRaw('deadline IS NULL')->orderBy('deadline')->limit(5)
            ->get(['no', 'kode_order', 'customer', 'instansi', 'jenis_order', 'jumlah', 'deadline', 'tahap_saat_ini', 'status_order']);
        $pic = $this->picTerakhir($orders->pluck('no'));
        // CS pemegang order (pesanan.ditangani_oleh); kosong jika order belum diverifikasi
        $pjCs = DB::table('pesanan as ps')->leftJoin('pengguna as h', 'h.id', '=', 'ps.ditangani_oleh')
            ->whereIn('ps.id', $orders->pluck('no'))
            ->select('ps.id as id', 'h.nama as nama')->get()->pluck('nama', 'id');
        $orders = $orders->map(function ($o) use ($pic, $pjCs) {
            $o->pic = $pic->get($o->no);
            $o->pj_cs = $pjCs->get($o->no);

            return $o;
        });

        return response()->json([
            'message' => 'Dashboard Owner berhasil diambil',
            'data' => [
                'bulan' => $bulan,
                'order_aktif' => $aktif,
                'dalam_produksi' => $dalamProduksi,
                'mendekati_deadline' => $mendekati,
                'pesanan_baru' => $baru,
                'menunggu_qc' => $menungguQc,
                'selesai' => $selesai,
                'stok_perlu_perhatian' => $stok->count(),
                'stok_habis' => $stokHabis,
                'stok_menipis' => $stok->count() - $stokHabis,
                'keuangan' => [
                    'pemasukan' => $pemasukan,
                    'uang_diterima' => $diterima,
                    'pengeluaran' => $pengeluaran,
                    'saldo_kas' => $diterima - $pengeluaran,
                    'piutang' => $piutang,
                    'target' => $target !== null ? (float) $target : null,
                ],
                'perhatian' => [
                    'pembelian_menunggu' => DB::table('pembelian')->where('status', 'DIAJUKAN')->count(),
                    'deadline_dekat' => $mendekati,
                    'invoice_belum_lunas' => DB::table('v_order')->whereNotNull('nomor_invoice')
                        ->where('status_order', '<>', 'BATAL')->where('status_pembayaran', '<>', 'LUNAS')->count(),
                ],
                'order_terbaru' => $orders,
                'pengajuan_pembelian' => $this->pengajuanPembelian(),
            ],
        ]);
    }

    public function produksi()
    {
        $batas = now()->addDays(3)->toDateString();
        $hariIni = now()->toDateString();

        $rows = DB::table('v_antrian_produksi as a')
            ->join('v_order as o', 'o.no', '=', 'a.pesanan_id')
            ->join('work_order as w', 'w.id', '=', 'a.work_order_id')
            ->orderByRaw('a.deadline IS NULL')->orderBy('a.deadline')
            ->get(['a.work_order_id', 'a.pesanan_id', 'a.kode_order', 'a.customer', 'a.produk', 'a.jumlah',
                'a.deadline', 'a.tahap_saat_ini', 'w.nomor_wo', 'o.urutan_tahap', 'o.instansi']);

        $pic = $this->picTerakhir($rows->pluck('pesanan_id'));

        $data = $rows->map(function ($r) use ($pic, $hariIni) {
            $tahap = $r->tahap_saat_ini;
            $r->pic = $pic->get($r->pesanan_id);
            $r->progres = (int) round((max((int) $r->urutan_tahap, 1) - 1) / 7 * 100);
            $r->status = $tahap === 'QC' ? 'Menunggu QC' : ($tahap === 'Packing' ? 'Siap Packing' : 'Berjalan');
            $r->state = $tahap === 'QC' ? 'qc' : ($tahap === 'Packing' ? 'packing' : 'berjalan');
            $r->terlambat = $r->deadline !== null && $r->deadline < $hariIni;

            return $r;
        });

        return response()->json([
            'message' => 'Monitoring produksi berhasil diambil',
            'ringkasan' => [
                'wo_aktif' => $rows->count(),
                'tahap_jahit' => $rows->where('tahap_saat_ini', self::TAHAP_JAHIT)->count(),
                'menunggu_qc' => $rows->where('tahap_saat_ini', 'QC')->count(),
                'mendekati_deadline' => $rows->filter(fn ($r) => $r->deadline !== null && $r->deadline <= $batas)->count(),
            ],
            'data' => $data,
        ]);
    }

    /** Atur target pemasukan untuk satu bulan (format bulan YYYY-MM). */
    public function setTarget(Request $request)
    {
        $v = $request->validate([
            'bulan' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'target_pemasukan' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ], [
            'bulan.regex' => 'Format bulan harus YYYY-MM.',
        ]);

        DB::table('target_bulanan')->updateOrInsert(
            ['bulan' => $v['bulan']],
            ['target_pemasukan' => $v['target_pemasukan'], 'diubah_oleh' => Auth::id()]
        );

        return response()->json([
            'message' => 'Target bulanan tersimpan',
            'data' => DB::table('target_bulanan')->where('bulan', $v['bulan'])->first(),
        ]);
    }

    /** Penanggung jawab terakhir per pesanan, dari riwayat_tahap. */
    private function picTerakhir(Collection $pesananIds): Collection
    {
        if ($pesananIds->isEmpty()) {
            return collect();
        }

        return DB::table('riwayat_tahap')
            ->whereIn('pesanan_id', $pesananIds)
            ->whereNotNull('penanggung_jawab')->where('penanggung_jawab', '<>', '')
            ->orderByDesc('id')
            ->get(['pesanan_id', 'penanggung_jawab'])
            ->unique('pesanan_id')
            ->pluck('penanggung_jawab', 'pesanan_id');
    }

    private function pengajuanPembelian(): Collection
    {
        $pb = DB::table('pembelian as p')
            ->leftJoin('supplier as s', 's.id', '=', 'p.supplier_id')
            ->leftJoin('pengguna as u', 'u.id', '=', 'p.diajukan_oleh')
            ->where('p.status', 'DIAJUKAN')->orderBy('p.id')
            ->get(['p.id', 'p.tanggal', 'p.keterangan', 's.nama as supplier', 'u.nama as pengaju']);

        if ($pb->isEmpty()) {
            return collect();
        }

        $item = DB::table('pembelian_item as i')->join('bahan_baku as b', 'b.id', '=', 'i.bahan_id')
            ->whereIn('i.pembelian_id', $pb->pluck('id'))
            ->get(['i.pembelian_id', 'i.jumlah', 'i.harga_satuan', 'b.nama', 'b.warna', 'b.satuan'])
            ->groupBy('pembelian_id');

        return $pb->map(function ($p) use ($item) {
            $p->kode = 'PB-' . substr((string) $p->tanggal, 0, 4) . '-' . str_pad((string) $p->id, 3, '0', STR_PAD_LEFT);
            $p->item = $item->get($p->id, collect())->values();
            $p->total = round($p->item->sum(fn ($i) => (float) $i->jumlah * (float) $i->harga_satuan), 2);

            return $p;
        })->values();
    }
}
