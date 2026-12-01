<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman Tracking Order (papan per tahap) untuk CS, Owner, dan Produksi.
 *
 * Sumber data (semua dari database, tidak ada data contoh):
 *  - kolom tahap     : tabel tahap_produksi (8 tahap, urut)
 *  - kartu order     : view v_order (order selain BATAL), tahap dari kolom tahap_saat_ini
 *  - dikonfirmasi oleh: tabel riwayat_perubahan (log perubahan status_order)
 *  - catatan         : tabel riwayat_tahap (catatan saat tahap diubah)
 *  - berkas WO       : tabel work_order
 */
class TrackingBoardController extends Controller
{
    /** Keterangan tampilan per tahap (tim penanggung jawab + deskripsi singkat). */
    private const INFO_TAHAP = [
        'Order Diterima'            => ['CUSTOMER SERVICE', 'Penerimaan dan verifikasi data pesanan'],
        'Persiapan/Pembelian Bahan' => ['TIM PRODUKSI', 'Menyiapkan atau membeli bahan baku'],
        'Cutting'                   => ['TIM PRODUKSI', 'Pemotongan bahan sesuai pola'],
        'Jahit/Bordir/Sablon'       => ['TIM PRODUKSI', 'Menjahit serta pengerjaan bordir dan sablon'],
        'Finishing'                 => ['TIM PRODUKSI', 'Perapian dan penyelesaian produk'],
        'QC'                        => ['TIM PRODUKSI', 'Pemeriksaan kualitas produk'],
        'Packing'                   => ['TIM PRODUKSI', 'Pengemasan pesanan'],
        'Selesai'                   => ['CS / OWNER', 'Pesanan sudah diserahkan ke pelanggan'],
    ];

    public function index()
    {
        // Peran pengguna bisa berisi lebih dari satu nilai (misalnya "CS,OWNER"),
        // jadi dicocokkan dengan str_contains untuk masing-masing peran yang diizinkan.
        $peran = strtoupper((string) Auth::user()->peran);
        $diizinkan = array_filter(['CS', 'OWNER', 'PRODUKSI'], fn ($p) => str_contains($peran, $p));

        if (!$diizinkan) {
            abort(403, 'Kamu tidak memiliki akses ke halaman Tracking.');
        }

        $stages = DB::table('tahap_produksi')->orderBy('urutan')->get()
            ->map(fn ($t) => [
                'id'   => (int) $t->urutan,
                'name' => $t->nama,
                'team' => self::INFO_TAHAP[$t->nama][0] ?? 'TIM PRODUKSI',
                'desc' => self::INFO_TAHAP[$t->nama][1] ?? '',
            ])->all();

        $rows = DB::table('v_order')->where('status_order', '<>', 'BATAL')
            ->orderBy('deadline')->orderBy('no')->get();
        $ids = $rows->pluck('no');

        // Siapa yang mengubah status order menjadi DIKONFIRMASI (log terbaru per order).
        $konfirmasi = DB::table('riwayat_perubahan as r')
            ->leftJoin('pengguna as u', 'u.id', '=', 'r.diubah_oleh')
            ->where('r.nama_tabel', 'pesanan')->where('r.kolom', 'status_order')
            ->where('r.nilai_baru', 'DIKONFIRMASI')->whereIn('r.id_data', $ids)
            ->orderBy('r.id')->get(['r.id_data', 'u.nama', 'u.username'])
            ->keyBy('id_data');

        $catatan = DB::table('riwayat_tahap as r')
            ->leftJoin('pengguna as u', 'u.id', '=', 'r.diubah_oleh')
            ->whereIn('r.pesanan_id', $ids)->whereNotNull('r.catatan')->where('r.catatan', '<>', '')
            ->orderByDesc('r.id')->get(['r.pesanan_id', 'r.catatan', 'r.waktu', 'u.nama'])
            ->groupBy('pesanan_id');

        $wo = DB::table('work_order')->whereIn('pesanan_id', $ids)->get()->keyBy('pesanan_id');

        $orders = $rows->map(function ($o) use ($konfirmasi, $catatan, $wo) {
            $k = $konfirmasi->get($o->no);
            $w = $wo->get($o->no);

            return [
                'code'      => $o->kode_order,
                'client'    => $o->customer . ($o->instansi ? ' · ' . $o->instansi : ''),
                'product'   => $o->jenis_order,
                'qty'       => ((int) $o->jumlah) . ' pcs',
                'stage'     => (int) $o->urutan_tahap,
                'status'    => $o->status_order === 'BARU'
                    ? 'Menunggu konfirmasi order'
                    : 'Tahap: ' . $o->tahap_saat_ini . ' · Pembayaran: ' . $o->status_pembayaran,
                'confirmed' => $k ? trim(($k->nama ?? '-') . ($k->username ? ' · @' . $k->username : '')) : null,
                'date'      => $o->deadline ? Carbon::parse($o->deadline)->translatedFormat('d F Y') : 'Belum ditentukan',
                'wo'        => $w ? [
                    'label' => 'Lihat Work Order WO-' . $o->no,
                    'url'   => $this->urlBerkas($w->berkas_wo) ?? '#',
                ] : null,
                'notes'     => $catatan->get($o->no, collect())->take(5)->map(fn ($n) => [
                    'by'   => $n->nama ?? 'Sistem',
                    'date' => Carbon::parse($n->waktu)->translatedFormat('d F Y, H.i'),
                    'text' => $n->catatan,
                ])->values()->all(),
            ];
        })->values()->all();

        return view('tracking.index', compact('stages', 'orders'));
    }

    private function urlBerkas(?string $berkas): ?string
    {
        if (!$berkas) {
            return null;
        }

        return preg_match('#^https?://#i', $berkas) ? $berkas : Storage::disk('public')->url($berkas);
    }
}
