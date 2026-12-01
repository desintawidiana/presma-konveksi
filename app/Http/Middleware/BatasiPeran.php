<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses halaman berdasarkan peran pengguna (CS, OWNER, PRODUKSI).
 *
 * Cara pakai di routes/web.php:
 *   Route::middleware(['auth', BatasiPeran::class . ':CS,OWNER'])->group(...);
 *
 * Kolom `peran` di tabel pengguna boleh berisi lebih dari satu peran
 * yang dipisah koma (misalnya "CS,OWNER"), jadi pencocokan memakai str_contains.
 */
class BatasiPeran
{
    public function handle(Request $request, Closure $next, string ...$perananDiizinkan): Response
    {
        $peranPengguna = strtoupper(trim((string) $request->user()?->peran));

        foreach ($perananDiizinkan as $peran) {
            if ($peran !== '' && str_contains($peranPengguna, strtoupper(trim($peran)))) {
                return $next($request);
            }
        }

        abort(403, 'Kamu tidak memiliki akses ke halaman ini.');
    }
}
