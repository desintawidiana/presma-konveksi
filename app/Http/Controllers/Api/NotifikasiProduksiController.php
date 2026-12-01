<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class NotifikasiProduksiController extends Controller
{
    private const IKON = [
        'DEADLINE_DEKAT' => 'schedule',
        'REVISI_QC' => 'verified',
        'STOK_MENIPIS' => 'warning',
    ];

    /**
     * Notifikasi dihitung langsung dari view v_notifikasi (tidak disimpan),
     * jadi status "sudah dibaca" belum ada di database. Sementara ditangani
     * di browser (localStorage) memakai kunci "jenis:pesanan_id".
     */
    public function index()
    {
        $data = DB::table('v_notifikasi')
            ->whereRaw('FIND_IN_SET(?, untuk_peran)', ['PRODUKSI'])
            ->get()
            ->map(fn ($n) => [
                'key' => $n->jenis . ':' . $n->pesanan_id,
                'jenis' => $n->jenis,
                'pesan' => $n->pesan,
                'ref_id' => $n->pesanan_id, // untuk STOK_MENIPIS ini id bahan, bukan pesanan
                'ikon' => self::IKON[$n->jenis] ?? 'notifications',
            ])
            ->values();

        return response()->json([
            'message' => 'Notifikasi berhasil diambil',
            'jumlah' => $data->count(),
            'data' => $data,
        ]);
    }
}
