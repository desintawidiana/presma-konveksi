<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Profil milik pengguna yang sedang login (semua peran).
 * Hanya bisa mengubah dirinya sendiri: nama tampilan dan kata sandi.
 * Username & peran hanya boleh diubah oleh Owner lewat pengelolaan pengguna.
 */
class ProfilController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'message' => 'Profil berhasil diambil',
            'data' => $this->data(Auth::user()),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $input = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:100'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.min' => 'Nama minimal 3 karakter.',
            'nama.max' => 'Nama maksimal 100 karakter.',
        ]);

        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();
        $pengguna->nama = trim($input['nama']);
        $pengguna->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'data' => $this->data($pengguna),
        ]);
    }

    public function ubahKataSandi(Request $request): JsonResponse
    {
        $input = $request->validate([
            'kata_sandi_lama' => ['required', 'string'],
            'kata_sandi_baru' => ['required', 'string', 'min:8', 'max:100', 'confirmed', 'different:kata_sandi_lama'],
        ], [
            'kata_sandi_lama.required' => 'Password saat ini wajib diisi.',
            'kata_sandi_baru.required' => 'Password baru wajib diisi.',
            'kata_sandi_baru.min' => 'Password baru minimal 8 karakter.',
            'kata_sandi_baru.confirmed' => 'Konfirmasi password baru tidak sama.',
            'kata_sandi_baru.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        /** @var Pengguna $pengguna */
        $pengguna = Auth::user();

        if (!Hash::check($input['kata_sandi_lama'], $pengguna->kata_sandi_hash)) {
            return response()->json([
                'message' => 'Password saat ini salah.',
                'errors' => ['kata_sandi_lama' => ['Password saat ini salah.']],
            ], 422);
        }

        $pengguna->kata_sandi_hash = Hash::make($input['kata_sandi_baru']);
        $pengguna->save();

        return response()->json(['message' => 'Password berhasil diganti']);
    }

    private function data(Pengguna $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'username' => $p->username,
            'peran' => $p->peran,
            'aktif' => (bool) $p->aktif,
            'dibuat_pada' => optional($p->dibuat_pada)->toDateString(),
        ];
    }
}
