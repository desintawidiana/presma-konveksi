<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvoicePembayaranController;
use App\Http\Controllers\TrackingBoardController;
use App\Http\Middleware\BatasiPeran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// HALAMAN UTAMA
Route::get('/', function () {
    return redirect()->route('login');
});

// HALAMAN LOGIN
Route::view('/login', 'auth.login')
    ->name('login');

// PROSES LOGIN
Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

// LOGOUT
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// PENGALIHAN DASHBOARD BERDASARKAN PERAN
Route::get('/dashboard', function () {
    $peran = trim((string) Auth::user()->peran);

    if ($peran === 'OWNER') {
        return redirect()->route('dashboard.owner');
    }

    if ($peran === 'CS') {
        return redirect()->route('dashboard.cs');
    }

    if ($peran === 'PRODUKSI') {
        return redirect()->route('dashboard.produksi');
    }

    abort(403, 'Kamu tidak memiliki akses ke halaman ini.');
})->middleware('auth')->name('dashboard');

// DASHBOARD OWNER
Route::get('/dashboard/owner', function () {
    if (Auth::user()->peran !== 'OWNER') {
        abort(403, 'Kamu tidak memiliki akses ke dashboard Owner.');
    }

    return view('owner.dashboard');
})->middleware('auth')->name('dashboard.owner');

// DASHBOARD CS
Route::get('/dashboard/cs', function () {
    if (!in_array(Auth::user()->peran, ['CS', 'OWNER', 'PRODUKSI'], true)) {
        abort(403, 'Kamu tidak memiliki akses ke dashboard CS.');
    }

    return view('cs.dashboard');
})->middleware('auth')->name('dashboard.cs');

// HALAMAN CUSTOMER CS
Route::get('/cs/customer', function () {
    if (!in_array(Auth::user()->peran, ['CS', 'OWNER', 'PRODUKSI'], true)) {
        abort(403, 'Kamu tidak memiliki akses ke halaman Customer.');
    }

    return view('cs.customer');
})->middleware('auth')->name('cs.customer');

// HALAMAN ORDER CS
Route::get('/cs/order', function () {
    if (!in_array(Auth::user()->peran, ['CS', 'OWNER', 'PRODUKSI'], true)) {
        abort(403, 'Kamu tidak memiliki akses ke halaman Order.');
    }

    return view('cs.order');
})->middleware('auth')->name('cs.order');

// HALAMAN DETAIL ORDER CS
Route::get('/cs/order/detail', function () {
    if (!in_array(Auth::user()->peran, ['CS', 'OWNER', 'PRODUKSI'], true)) {
        abort(403, 'Kamu tidak memiliki akses ke halaman Detail Order.');
    }

    return view('cs.order-detail');
})->middleware('auth')->name('cs.order.detail');

// PREVIEW FRONTEND (LOCAL)
if (app()->environment('local')) {

    // Preview Owner
    Route::view('/owner', 'owner.dashboard')
        ->name('owner.preview');

    // Preview Customer Service
    Route::view('/preview-cs', 'cs.dashboard')
        ->name('cs.preview');

    // Alias preview CS
    Route::view('/cs', 'cs.dashboard');

    Route::view('/preview-customer', 'cs.customer')
        ->name('cs.customer.preview');

    Route::view('/preview-order', 'cs.order')
        ->name('cs.order.preview');
}

// PREVIEW DETAIL ORDER
Route::view('/preview-order/detail', 'cs.order-detail')
    ->name('cs.order.detail.preview');

// HALAMAN PUBLIK PELANGGAN (tanpa login)
// /order     : form pesanan, mengirim ke POST /api/form-order
// /cek-order : cek status dengan kode tracking, membaca GET /api/tracking/{kode}
Route::view('/order', 'cs.public-order')->name('order.form');
Route::view('/cek-order', 'cs.public-order-check')->name('order.cek');

// HALAMAN KHUSUS CS
// Pembatasan peran memakai middleware BatasiPeran (app/Http/Middleware/BatasiPeran.php).
Route::middleware(['auth', BatasiPeran::class . ':CS'])->group(function () {
    // Wizard order yang sama dengan form pelanggan; order tercatat "Dibuat CS".
    Route::get('/cs/order/baru', function () {
        return view('cs.public-order', ['modeCs' => true]);
    })->name('cs.order.baru');

    Route::get('/cs/notifikasi', function () {
        return view('cs.notification');
    })->name('cs.notification');

    Route::get('/cs/profil', function () {
        return view('cs.profile');
    })->name('cs.profile');
});

// HALAMAN BERSAMA (CS, OWNER, PRODUKSI)
Route::middleware(['auth', BatasiPeran::class . ':CS,OWNER,PRODUKSI'])->group(function () {
    Route::get('/cs/work-order', function () {
        return view('cs.work-order');
    })->name('cs.work-order');

    Route::get('/cs/invoice-pembayaran', [InvoicePembayaranController::class, 'index'])
        ->name('cs.invoice');

    // Alias nama dari frontend. Satu URL tidak boleh punya dua nama (nama pertama akan
    // hilang), jadi alias dibuat sebagai pengalihan dari URL lain ke halaman yang sama.
    Route::redirect('/cs/invoice', '/cs/invoice-pembayaran')
        ->name('cs.invoice-pembayaran.preview');

    Route::get('/cs/tracking', [TrackingBoardController::class, 'index'])->name('cs.tracking');
    Route::get('/tracking', [TrackingBoardController::class, 'index'])->name('tracking.index');
});

// ROLE PRODUKSI (dan OWNER)
// Halaman stok dan pembelian masih data dummy frontend.
Route::middleware(['auth', BatasiPeran::class . ':PRODUKSI,OWNER'])->group(function () {
    Route::get('/dashboard/produksi', function () {
        return view('produksi.dashboard');
    })->name('dashboard.produksi');

    Route::get('/produksi/order', function () {
        return view('produksi.order');
    })->name('produksi.order');

    Route::get('/produksi/proses', function () {
        return view('produksi.proses');
    })->name('produksi.proses');

    Route::get('/produksi/stok', function () {
        return view('produksi.stok');
    })->name('produksi.stok');

    Route::get('/produksi/pembelian', function () {
        return view('produksi.pembelian');
    })->name('produksi.pembelian');

    Route::get('/produksi/notifikasi', function () {
        return view('produksi.notifikasi');
    })->name('produksi.notifikasi');

    Route::get('/produksi/profil', function () {
        return view('produksi.profil');
    })->name('produksi.profil');

    Route::get('/produksi/tracking', function () {
        return redirect()->route('cs.tracking');
    })->name('produksi.tracking');
});

// ROLE OWNER
Route::middleware(['auth', BatasiPeran::class . ':OWNER'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::view('/order', 'owner.order')->name('order');
        Route::view('/produksi', 'owner.produksi')->name('produksi');
        Route::get('/tracking', fn () => redirect()->route('cs.tracking'))->name('tracking');
        Route::view('/inventaris', 'owner.inventaris')->name('inventaris');
        Route::view('/keuangan', 'owner.keuangan')->name('keuangan');
        Route::view('/laporan', 'owner.laporan')->name('laporan');
        Route::view('/karyawan', 'owner.karyawan')->name('karyawan');
        Route::view('/notifikasi', 'owner.notifikasi')->name('notifikasi');
        Route::view('/profil', 'owner.profil')->name('profil');

        Route::patch('/profil', function (\Illuminate\Http\Request $request) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
            ]);

            $user = $request->user();
            $user->nama = $data['name'];
            $user->no_telepon = $data['phone'] ?? null;
            $user->save();

            return back()->with('success', 'Profil berhasil diperbarui.');
        })->name('profile.update');

        Route::patch('/profil/password', function (\Illuminate\Http\Request $request) {
            $data = $request->validate([
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)],
            ]);

            $user = $request->user();
            $user->kata_sandi_hash = \Illuminate\Support\Facades\Hash::make($data['password']);
            $user->save();

            return back()->with('success', 'Password berhasil diperbarui.');
        })->name('profile.password');
    });

// Data stok untuk dashboard Produksi (dipanggil produksi.js)
\Illuminate\Support\Facades\Route::middleware(['auth','peran:PRODUKSI,OWNER'])->get('/produksi/data/stok', [\App\Http\Controllers\Api\StokController::class, 'index']);
