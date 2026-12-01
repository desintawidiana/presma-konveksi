<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan akun karyawan oleh Owner (tabel pengguna).
 * Aturan: Owner membuat akun CS atau Produksi, mengaktifkan/menonaktifkan,
 * mereset password, dan menghapus akun yang belum punya riwayat.
 * Akun Owner tidak bisa diubah dari sini (profilnya lewat halaman Profil).
 */
class KaryawanController extends Controller
{
    public function index()
    {
        $data = DB::table('pengguna')
            ->orderByRaw("FIND_IN_SET('OWNER', peran) DESC")->orderBy('id')
            ->get(['id', 'nama', 'username', 'no_telepon', 'peran', 'aktif', 'dibuat_pada']);

        $punya = fn (string $p) => $data->filter(fn ($u) => in_array($p, explode(',', (string) $u->peran), true))->count();

        return response()->json([
            'message' => 'Data karyawan berhasil diambil',
            'ringkasan' => [
                'total' => $data->count(),
                'cs' => $punya('CS'),
                'produksi' => $punya('PRODUKSI'),
                'nonaktif' => $data->where('aktif', 0)->count(),
            ],
            'data' => $data,
            'saya' => Auth::id(),
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._@-]+$/', Rule::unique('pengguna', 'username')],
            'no_telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'peran' => ['required', Rule::in(['CS', 'PRODUKSI'])],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'nama.min' => 'Nama minimal 3 karakter.',
            'username.unique' => 'Username sudah dipakai akun lain.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, @, dan tanda hubung.',
            'no_telepon.regex' => 'Nomor telepon tidak valid.',
            'peran.in' => 'Peran harus CS atau Produksi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $id = DB::table('pengguna')->insertGetId([
            'nama' => trim($v['nama']),
            'username' => trim($v['username']),
            'no_telepon' => $v['no_telepon'] ?? null,
            'kata_sandi_hash' => Hash::make($v['password']),
            'peran' => $v['peran'],
            'aktif' => 1,
        ]);

        return response()->json([
            'message' => 'Akun karyawan berhasil dibuat',
            'data' => DB::table('pengguna')->where('id', $id)->first(['id', 'nama', 'username', 'no_telepon', 'peran', 'aktif', 'dibuat_pada']),
        ], 201);
    }

    public function ubahStatus(Request $request, int $id)
    {
        $v = $request->validate(['aktif' => ['required', 'boolean']]);
        [$akun, $galat] = $this->akunBiasa($id);
        if ($galat) {
            return $galat;
        }

        DB::table('pengguna')->where('id', $id)->update(['aktif' => $v['aktif'] ? 1 : 0]);
        if (!$v['aktif']) {
            $this->akhiriSesi($id);
        }

        return response()->json(['message' => $v['aktif'] ? 'Akun diaktifkan' : 'Akun dinonaktifkan']);
    }

    public function resetKataSandi(Request $request, int $id)
    {
        $v = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);
        [$akun, $galat] = $this->akunBiasa($id);
        if ($galat) {
            return $galat;
        }

        DB::table('pengguna')->where('id', $id)->update(['kata_sandi_hash' => Hash::make($v['password'])]);
        $this->akhiriSesi($id);

        return response()->json(['message' => 'Password akun berhasil direset']);
    }

    public function hapus(int $id)
    {
        [$akun, $galat] = $this->akunBiasa($id);
        if ($galat) {
            return $galat;
        }

        try {
            DB::table('pengguna')->where('id', $id)->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                return response()->json([
                    'message' => 'Akun ini sudah memiliki riwayat aktivitas (order, pembayaran, dan lain-lain), jadi tidak bisa dihapus. Nonaktifkan saja.',
                ], 422);
            }
            throw $e;
        }

        return response()->json(['message' => 'Akun dihapus']);
    }

    /** @return array{0: object|null, 1: JsonResponse|null} */
    private function akunBiasa(int $id): array
    {
        $akun = DB::table('pengguna')->where('id', $id)->first(['id', 'nama', 'peran']);
        if (!$akun) {
            return [null, response()->json(['message' => 'Akun tidak ditemukan.'], 404)];
        }
        if (in_array('OWNER', explode(',', (string) $akun->peran), true)) {
            return [null, response()->json(['message' => 'Akun Owner tidak bisa diubah dari halaman ini.'], 403)];
        }
        if ((int) $akun->id === (int) Auth::id()) {
            return [null, response()->json(['message' => 'Anda tidak bisa mengubah akun Anda sendiri dari halaman ini.'], 422)];
        }

        return [$akun, null];
    }

    /** Keluarkan akun dari semua sesi login yang masih aktif (hanya jika sesi disimpan di database). */
    private function akhiriSesi(int $id): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $id)->delete();
        }
    }
}
