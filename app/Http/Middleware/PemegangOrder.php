<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Aksi yang mengubah sebuah order hanya boleh dilakukan CS pemegang order itu
 * (CS yang pertama memverifikasinya, kolom pesanan.ditangani_oleh) atau Owner.
 *
 *  - Order BARU (belum diverifikasi) boleh diproses CS mana pun; konfirmasi
 *    otomatis menjadikan pelakunya sebagai pemegang (diatur trigger database).
 *  - Order yang sudah diverifikasi dan dipegang CS lain: ditolak (403).
 *  - Order yang sudah diverifikasi tetapi tidak punya pemegang: hanya Owner.
 *
 * Pemakaian di route: ->middleware(PemegangOrder::class)
 * Membaca parameter route {pesanan} atau {workOrder}.
 */
class PemegangOrder
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Belum login.'], 401);
        }

        $peran = array_map('trim', explode(',', (string) $user->peran));
        if (in_array('OWNER', $peran, true)) {
            return $next($request);
        }

        $pesananId = $this->pesananId($request);
        if ($pesananId === null) {
            return $next($request);
        }

        $order = DB::table('pesanan as p')
            ->leftJoin('pengguna as h', 'h.id', '=', 'p.ditangani_oleh')
            ->where('p.id', $pesananId)
            ->first(['p.status_order', 'p.ditangani_oleh', 'h.nama as pemegang']);

        if (!$order) {
            return $next($request); // biarkan route-model binding menghasilkan 404
        }

        if ($order->ditangani_oleh === null) {
            if ($order->status_order === 'DIKONFIRMASI') {
                return response()->json([
                    'message' => 'Order ini belum memiliki pemegang. Hubungi Owner untuk menetapkan CS yang menanganinya.',
                ], 403);
            }

            return $next($request); // BARU atau BATAL tanpa pemegang
        }

        if ((int) $order->ditangani_oleh === (int) $user->id) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Order ini ditangani oleh ' . $order->pemegang . '. Hanya CS tersebut atau Owner yang dapat mengubahnya.',
        ], 403);
    }

    private function pesananId(Request $request): ?int
    {
        $route = $request->route();
        if (!$route) {
            return null;
        }

        $pesanan = $route->parameter('pesanan');
        if ($pesanan !== null) {
            return (int) ($pesanan instanceof Model ? $pesanan->getKey() : $pesanan);
        }

        $wo = $route->parameter('workOrder');
        if ($wo !== null) {
            if ($wo instanceof Model) {
                return (int) $wo->pesanan_id;
            }
            $id = DB::table('work_order')->where('id', $wo)->value('pesanan_id');

            return $id !== null ? (int) $id : null;
        }

        return null;
    }
}
