<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Cek kredensial dulu (tanpa syarat aktif) supaya pesan akun nonaktif hanya
        // tampil untuk pemilik akun yang benar-benar memasukkan password yang benar.
        $authenticated = Auth::attempt([
            'username' => $credentials['identifier'],
            'password' => $credentials['password'],
        ]);

        if ($authenticated && !(int) Auth::user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors([
                    'identifier' => 'Akun telah dinonaktifkan. Hubungi Owner untuk mengaktifkannya kembali.',
                ])
                ->onlyInput('identifier');
        }

        if (!$authenticated) {
            return back()
                ->withErrors([
                    'identifier' => 'Email/username atau kata sandi salah.',
                ])
                ->onlyInput('identifier');
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}