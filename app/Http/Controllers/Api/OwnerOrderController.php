<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Owner: daftar CS aktif dan pemindahan pemegang order. */
class OwnerOrderController extends Controller
{
    /** CS yang aktif (untuk pilihan tujuan pemindahan). */
    public function daftarCs()
    {
        return response()->json([
            'message' => 'Daftar CS berhasil diambil',
            'data' => DB::table('pengguna')
                ->where('aktif', 1)->whereRaw("FIND_IN_SET('CS', peran) > 0")
                ->orderBy('nama')->get(['id', 'nama', 'username']),
        ]);
    }

    /** Pindahkan order yang sudah diverifikasi ke CS lain (mis. CS berhenti atau cuti). */
    public function pindah(Request $request, int $pesanan)
    {
        $v = $request->validate(['cs_id' => ['required', 'integer']]);

        $cs = DB::table('pengguna')
            ->where('id', $v['cs_id'])->where('aktif', 1)->whereRaw("FIND_IN_SET('CS', peran) > 0")
            ->first(['id', 'nama']);
        if (!$cs) {
            return response()->json(['message' => 'CS tujuan tidak ditemukan atau tidak aktif.'], 422);
        }

        $order = DB::table('pesanan')->where('id', $pesanan)->first(['id', 'status_order', 'ditangani_oleh']);
        if (!$order) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }
        if ($order->status_order !== 'DIKONFIRMASI') {
            return response()->json(['message' => 'Hanya order yang sudah diverifikasi yang bisa dipindahkan.'], 422);
        }
        if ((int) $order->ditangani_oleh === (int) $cs->id) {
            return response()->json(['message' => 'Order ini sudah ditangani ' . $cs->nama . '.'], 422);
        }

        // @id_pengguna dibaca trigger untuk mencatat siapa yang memindahkan (riwayat_perubahan)
        DB::statement('SET @id_pengguna = ?', [Auth::id()]);
        DB::table('pesanan')->where('id', $pesanan)->update(['ditangani_oleh' => $cs->id]);

        return response()->json([
            'message' => 'Order dipindahkan ke ' . $cs->nama,
            'data' => ['pesanan_id' => $pesanan, 'ditangani_oleh' => $cs->id, 'ditangani_oleh_nama' => $cs->nama],
        ]);
    }
}
