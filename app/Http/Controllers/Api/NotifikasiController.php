<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Notifikasi untuk semua peran (CS, Owner, Produksi) dengan riwayat.
 *
 *  - Sumber kondisi : view v_notifikasi (dihitung dari data saat ini).
 *  - Riwayat        : tabel notifikasi. Setiap kali daftar diminta, sinkron() membandingkan
 *                     v_notifikasi dengan catatan yang masih terbuka: kondisi baru dicatat
 *                     (dibuat_pada), kondisi yang sudah hilang atau pesannya berubah ditutup
 *                     (selesai_pada). Catatan selesai disimpan 90 hari.
 *  - Status dibaca  : tabel notifikasi_dibaca, per pengguna dan per catatan notifikasi.
 *  - Tampilan       : ?sebagai=CS|OWNER|PRODUKSI memilih peran yang dilihat.
 */
class NotifikasiController extends Controller
{
    private const URUTAN_PERAN = ['OWNER', 'PRODUKSI', 'CS'];
    private const BATAS_RIWAYAT = 300;

    // [judul, ikon, kategori, kelas warna, prioritas tampil (kecil = atas)]
    private const JENIS = [
        'REVISI_QC' => ['Perlu Revisi dari QC', 'precision_manufacturing', 'produksi', 'production', 1],
        'DEADLINE_DEKAT' => ['Deadline Mendekati', 'schedule', 'pesanan', 'order', 2],
        'STOK_MENIPIS' => ['Stok Bahan Menipis', 'inventory_2', 'stok', 'production', 3],
        'PEMBAYARAN' => ['Pembayaran Belum Lunas', 'payments', 'pembayaran', 'payment', 4],
        'PERLU_DILENGKAPI' => ['Data Pesanan Belum Lengkap', 'edit_note', 'pesanan', 'order', 5],
        'ORDER_BARU' => ['Pesanan Baru Masuk', 'shopping_bag', 'pesanan', 'order', 6],
        'PEMBELIAN_MENUNGGU' => ['Pengajuan Pembelian Bahan', 'shopping_cart', 'stok', 'production', 7],
        'ORDER_SELESAI' => ['Pesanan Siap Diserahkan', 'local_shipping', 'pengiriman', 'delivery', 8],
    ];

    // Jenis yang ref_id-nya menunjuk ke pesanan (selain itu: bahan atau pembelian).
    private const JENIS_PESANAN = ['ORDER_BARU', 'PERLU_DILENGKAPI', 'DEADLINE_DEKAT', 'PEMBAYARAN', 'REVISI_QC', 'ORDER_SELESAI'];

    /** GET /api/notifikasi?sebagai=CS&limit=5&riwayat=1 */
    public function index(Request $request): JsonResponse
    {
        $peranUser = $this->peranPengguna();
        $sebagai = $this->peranAktif($request, $peranUser);
        $userId = (int) Auth::id();

        $this->sinkron();

        $riwayat = filter_var($request->input('riwayat'), FILTER_VALIDATE_BOOLEAN);
        $items = $this->daftar($userId, $sebagai, $riwayat);

        $limit = (int) $request->input('limit');
        $data = $limit > 0 ? $items->take($limit)->values() : $items;

        return response()->json([
            'message' => 'Notifikasi berhasil diambil',
            'total' => $items->where('aktif', true)->count(),
            'belum_dibaca' => $this->hitungBelum($userId, $sebagai),
            'data' => $data,
        ]);
    }

    /** POST /api/notifikasi/dibaca  {id}  atau  {semua: true}  (+ sebagai) */
    public function tandaiDibaca(Request $request): JsonResponse
    {
        $v = $request->validate([
            'id' => ['nullable', 'integer'],
            'semua' => ['nullable', 'boolean'],
            'sebagai' => ['nullable', 'string', 'max:20'],
        ]);

        $semua = (bool) ($v['semua'] ?? false);
        if (!$semua && !isset($v['id'])) {
            return response()->json(['message' => 'Tentukan notifikasi yang ditandai, atau gunakan semua.'], 422);
        }

        $userId = (int) Auth::id();
        $sebagai = $this->peranAktif($request, $this->peranPengguna());

        $q = $this->belumDibaca($userId, $sebagai);
        if (!$semua) {
            $q->where('n.id', (int) $v['id']);
        }

        $baris = $q->pluck('n.id')->map(fn ($id) => ['pengguna_id' => $userId, 'notifikasi_id' => (int) $id])->all();
        if ($baris) {
            DB::table('notifikasi_dibaca')->insertOrIgnore($baris);
        }

        return response()->json([
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'belum_dibaca' => $this->hitungBelum($userId, $sebagai),
        ]);
    }

    // ------------------------------------------------------------------ sinkron

    /**
     * Samakan catatan `notifikasi` dengan kondisi v_notifikasi saat ini.
     * GET_LOCK mencegah dua permintaan bersamaan membuat catatan ganda.
     */
    private function sinkron(): void
    {
        $kunci = DB::selectOne("SELECT GET_LOCK('sinkron_notifikasi', 5) AS ok");
        if (!$kunci || (int) $kunci->ok !== 1) {
            return; // sinkronisasi lain sedang berjalan; hasilnya sudah cukup baru
        }

        try {
            $sekarang = DB::table('v_notifikasi')->get()
                ->unique(fn ($n) => $n->jenis . ':' . (int) $n->pesanan_id)
                ->keyBy(fn ($n) => $n->jenis . ':' . (int) $n->pesanan_id);

            $terbuka = DB::table('notifikasi')->whereNull('selesai_pada')->get()
                ->keyBy(fn ($n) => $n->jenis . ':' . $n->ref_id);

            $tutup = [];
            foreach ($terbuka as $kunciBaris => $n) {
                $s = $sekarang->get($kunciBaris);
                if (!$s || $this->potong($s->pesan) !== $n->pesan || $this->setPeran($s->untuk_peran) !== $n->untuk_peran) {
                    $tutup[] = $n->id;
                }
            }

            $baru = [];
            foreach ($sekarang as $kunciBaris => $s) {
                $n = $terbuka->get($kunciBaris);
                if ($n && !in_array($n->id, $tutup, true)) {
                    continue;
                }
                $baru[] = [
                    'jenis' => $s->jenis,
                    'ref_id' => (int) $s->pesanan_id,
                    'untuk_peran' => $this->setPeran($s->untuk_peran),
                    'pesan' => $this->potong($s->pesan),
                ];
            }

            if ($tutup) {
                DB::table('notifikasi')->whereIn('id', $tutup)->update(['selesai_pada' => DB::raw('NOW()')]);
            }
            if ($baru) {
                DB::table('notifikasi')->insert($baru);
            }

            // Bersihkan riwayat lama (sesekali saja); status dibaca ikut terhapus lewat ON DELETE CASCADE.
            if (random_int(1, 20) === 1) {
                DB::table('notifikasi')->whereNotNull('selesai_pada')
                    ->where('selesai_pada', '<', DB::raw('NOW() - INTERVAL 90 DAY'))->delete();
            }
        } finally {
            DB::selectOne("SELECT RELEASE_LOCK('sinkron_notifikasi')");
        }
    }

    // ------------------------------------------------------------------ bantu

    /** Query notifikasi aktif peran $sebagai yang belum dibaca pengguna ini. */
    private function belumDibaca(int $userId, string $sebagai)
    {
        return DB::table('notifikasi as n')
            ->leftJoin('notifikasi_dibaca as d', function ($j) use ($userId) {
                $j->on('d.notifikasi_id', '=', 'n.id')->where('d.pengguna_id', '=', $userId);
            })
            ->whereNull('n.selesai_pada')
            ->whereNull('d.dibaca_pada')
            ->whereRaw('FIND_IN_SET(?, n.untuk_peran)', [$sebagai]);
    }

    private function hitungBelum(int $userId, string $sebagai): int
    {
        return $this->belumDibaca($userId, $sebagai)->count();
    }

    /** Daftar notifikasi peran $sebagai. $termasukRiwayat = true menyertakan yang sudah selesai. */
    private function daftar(int $userId, string $sebagai, bool $termasukRiwayat): Collection
    {
        $q = DB::table('notifikasi as n')
            ->leftJoin('notifikasi_dibaca as d', function ($j) use ($userId) {
                $j->on('d.notifikasi_id', '=', 'n.id')->where('d.pengguna_id', '=', $userId);
            })
            ->whereRaw('FIND_IN_SET(?, n.untuk_peran)', [$sebagai])
            ->orderByDesc('n.dibuat_pada')->orderByDesc('n.id')
            ->limit(self::BATAS_RIWAYAT);

        if (!$termasukRiwayat) {
            $q->whereNull('n.selesai_pada');
        }

        $items = $q->get(['n.*', 'd.dibaca_pada'])->map(function ($n) use ($sebagai) {
            $meta = self::JENIS[$n->jenis] ?? [$n->jenis, 'notifications', 'pesanan', 'order', 99];
            [$tautan, $aksi] = $this->tautan($sebagai, $n->jenis, (int) $n->ref_id);

            return [
                'id' => (int) $n->id,
                'jenis' => $n->jenis,
                'ref_id' => (int) $n->ref_id,
                'judul' => $meta[0],
                'ikon' => $meta[1],
                'kategori' => $meta[2],
                'kelas' => $meta[3],
                'prioritas' => $meta[4],
                'pesan' => $n->pesan,
                'tautan' => $tautan,
                'aksi' => $aksi,
                'aktif' => $n->selesai_pada === null,
                'dibaca' => $n->dibaca_pada !== null,
                'waktu' => (string) $n->dibuat_pada,
                'selesai' => $n->selesai_pada === null ? null : (string) $n->selesai_pada,
            ];
        });

        if ($termasukRiwayat) {
            return $items->values(); // kronologis: terbaru di atas
        }

        // Daftar aktif: belum dibaca dulu, lalu prioritas, lalu terbaru.
        return $items->sortBy([['dibaca', 'asc'], ['prioritas', 'asc'], ['waktu', 'desc']])->values();
    }

    /** Tujuan klik per peran dan jenis: [url relatif, label tombol]. */
    private function tautan(string $peran, string $jenis, int $ref): array
    {
        $pesanan = in_array($jenis, self::JENIS_PESANAN, true);

        return match ($peran) {
            'PRODUKSI' => $pesanan
                ? [route('produksi.proses', [], false) . '?id=' . $ref, 'Buka Produksi']
                : [route('produksi.stok', [], false), 'Lihat Stok'],
            'OWNER' => $pesanan
                ? [route('cs.order.detail', [], false) . '?id=' . $ref, 'Lihat Pesanan']
                : [route('owner.inventaris', [], false), 'Lihat Inventaris'],
            default => [route('cs.order.detail', [], false) . '?id=' . $ref, 'Lihat Pesanan'],
        };
    }

    private function potong(?string $pesan): string
    {
        return mb_substr((string) $pesan, 0, 500);
    }

    private function setPeran(?string $untuk): string
    {
        $p = array_values(array_unique(array_filter(array_map(fn ($x) => strtoupper(trim($x)), explode(',', (string) $untuk)))));
        sort($p);

        return implode(',', $p);
    }

    private function peranPengguna(): array
    {
        return array_values(array_filter(array_map(
            fn ($p) => strtoupper(trim($p)),
            explode(',', (string) Auth::user()->peran)
        )));
    }

    private function peranAktif(Request $request, array $peranUser): string
    {
        $minta = strtoupper((string) $request->input('sebagai'));
        if (in_array($minta, $peranUser, true)) {
            return $minta;
        }
        foreach (self::URUTAN_PERAN as $p) {
            if (in_array($p, $peranUser, true)) {
                return $p;
            }
        }
        abort(403, 'Peran pengguna tidak dikenali.');
    }
}
