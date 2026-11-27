<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

/**
 * Trigger/prosedur di MySQL melempar SQLSTATE 45000 dengan pesan yang sudah
 * ramah (mis. "Stok tidak mencukupi ..."). Trait ini mengubahnya menjadi 422
 * supaya frontend menampilkan pesannya, bukan 500.
 */
trait TanganiGalatDb
{
    protected function galatDb(QueryException $e): JsonResponse
    {
        $sqlState = $e->errorInfo[0] ?? null;

        if ($sqlState === '45000') {
            return response()->json(['message' => $e->errorInfo[2] ?? 'Aksi ditolak oleh database.'], 422);
        }

        throw $e; // galat lain tetap 500 agar kelihatan di log
    }
}
