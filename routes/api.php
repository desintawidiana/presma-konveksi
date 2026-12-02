<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FormOrderController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\PelangganController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\ProduksiController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\WorkOrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StokController;
use App\Http\Controllers\Api\PembelianController;
use App\Http\Controllers\Api\InventarisController;
use App\Http\Controllers\Api\NotifikasiProduksiController;
use App\Http\Controllers\Api\OwnerController;
use App\Http\Controllers\Api\OwnerLaporanController;
use App\Http\Controllers\Api\KaryawanController;
use App\Http\Controllers\Api\OwnerOrderController;
use App\Http\Middleware\PemegangOrder;

/*
|--------------------------------------------------------------------------
| API Presma Konveksi
|--------------------------------------------------------------------------
| Alur bisnis (sesuai aturan trigger di database):
|   Form order -> Verifikasi (DIKONFIRMASI) -> Invoice -> DP -> Work Order
|   -> Diteruskan ke Produksi -> Tahap produksi -> QC -> Packing -> Selesai
*/

// ===== PUBLIK (tanpa login, dibatasi laju request) ========================
Route::post('/form-order', [FormOrderController::class, 'store'])
    ->middleware('throttle:10,1');

Route::get('/tracking/{kode}', [TrackingController::class, 'show'])
    ->middleware('throttle:30,1');

// ===== TERLINDUNGI: login sesi (web) + pencatat pengguna untuk trigger ====
// 'web' dipakai agar sesi & CSRF aktif (frontend Blade satu domain dengan API).
Route::middleware(['web', 'auth', 'db.user'])->group(function () {

    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/notifikasi', [LaporanController::class, 'notifikasi']);

    // --- Profil milik sendiri (semua peran) ---
    Route::get('/profil', [ProfilController::class, 'show']);
    Route::put('/profil', [ProfilController::class, 'update']);
    Route::put('/profil/kata-sandi', [ProfilController::class, 'ubahKataSandi'])
        ->middleware('throttle:5,1');

    // --- Semua peran: referensi tahap produksi ---
    Route::get('/tahap-produksi', [ProduksiController::class, 'tahap']);

    // --- CS & Owner: pelanggan, pesanan, invoice, pembayaran, work order ---
    Route::middleware('peran:CS,OWNER')->group(function () {
        Route::apiResource('pelanggan', PelangganController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        // Membaca order: semua CS boleh melihat semua order (ada label pemegang)
        Route::apiResource('pesanan', PesananController::class)
            ->only(['index', 'show', 'store']);

        Route::get('/dashboard/cs', [DashboardController::class, 'cs']);

        // Buat order lewat wizard CS (sumber order = CS)
        Route::post('/form-order-cs', [FormOrderController::class, 'storeOlehCs']);

        // Daftar untuk halaman Invoice & Pembayaran dan Work Order
        Route::get('/invoice', [InvoiceController::class, 'index']);
        Route::get('/invoice-siap', [InvoiceController::class, 'siap']);
        Route::get('/pembayaran', [PembayaranController::class, 'daftar']);
        Route::get('/work-order', [WorkOrderController::class, 'index']);
        Route::get('/work-order-siap', [WorkOrderController::class, 'siap']);

        Route::get('/pesanan/{pesanan}/invoice', [InvoiceController::class, 'show']);
        Route::get('/pesanan/{pesanan}/pembayaran', [PembayaranController::class, 'index']);

        // Mengubah order: hanya CS pemegang order (CS yang memverifikasinya) atau Owner.
        // Order BARU boleh diambil CS mana pun lewat konfirmasi.
        Route::middleware(PemegangOrder::class)->group(function () {
            Route::match(['put', 'patch'], '/pesanan/{pesanan}', [PesananController::class, 'update'])
                ->name('pesanan.update');
            Route::post('/pesanan/{pesanan}/konfirmasi', [PesananController::class, 'konfirmasi']);
            Route::post('/pesanan/{pesanan}/batal', [PesananController::class, 'batal']);
            Route::post('/pesanan/{pesanan}/serah-terima', [PesananController::class, 'serahTerima']);

            Route::post('/pesanan/{pesanan}/invoice', [InvoiceController::class, 'store']);
            Route::delete('/pesanan/{pesanan}/invoice', [InvoiceController::class, 'destroy']);

            Route::post('/pesanan/{pesanan}/pembayaran', [PembayaranController::class, 'store']);

            Route::post('/pesanan/{pesanan}/work-order', [WorkOrderController::class, 'store']);
            Route::post('/work-order/{workOrder}/teruskan', [WorkOrderController::class, 'teruskan']);
            Route::delete('/work-order/{workOrder}', [WorkOrderController::class, 'destroy']);
        });
    });

    // --- CS, Owner & Produksi: lihat WO dan riwayat tahap ---
    Route::middleware('peran:CS,OWNER,PRODUKSI')->group(function () {
        Route::get('/pesanan/{pesanan}/work-order', [WorkOrderController::class, 'show']);
        Route::get('/pesanan/{pesanan}/riwayat-tahap', [ProduksiController::class, 'riwayatTahap']);
    });

        // --- Produksi & Owner: antrian, ubah tahap, QC, stok, pembelian ---
    Route::middleware('peran:PRODUKSI,OWNER')->group(function () {
        Route::get('/antrian-produksi', [ProduksiController::class, 'antrian']);
        Route::post('/pesanan/{pesanan}/tahap', [ProduksiController::class, 'ubahTahap']);
        Route::post('/work-order/{workOrder}/qc', [ProduksiController::class, 'catatQc']);

        Route::get('/stok', [StokController::class, 'index']);
        Route::get('/stok/peringatan', [StokController::class, 'peringatan']);
        Route::get('/stok/riwayat', [StokController::class, 'riwayat']);
        Route::get('/pembelian', [PembelianController::class, 'index']);
        Route::get('/pembelian/opsi', [PembelianController::class, 'opsi']);
    });

    // --- Produksi saja: mencatat stok, mengajukan pembelian ---
    Route::middleware('peran:PRODUKSI')->group(function () {
        Route::post('/stok/pemakaian', [StokController::class, 'pemakaian']);
        Route::post('/stok/opname', [StokController::class, 'opname']);
        Route::post('/pembelian', [PembelianController::class, 'store']);
        Route::post('/pembelian/{id}/terima', [PembelianController::class, 'terima']);
        Route::get('/notifikasi-produksi', [NotifikasiProduksiController::class, 'index']);
    });

    // --- Owner saja: koreksi/hapus pembayaran & laporan ---
    Route::middleware('peran:OWNER')->group(function () {
        Route::put('/pembayaran/{pembayaran}', [PembayaranController::class, 'update']);
        Route::delete('/pembayaran/{pembayaran}', [PembayaranController::class, 'destroy']);

        Route::get('/laporan/{nama}', [LaporanController::class, 'tampil']);
        Route::post('/pembelian/{id}/setujui', [PembelianController::class, 'setujui']);
        Route::post('/pembelian/{id}/tolak', [PembelianController::class, 'tolak']);
        
        Route::get('/owner/dashboard', [OwnerController::class, 'dashboard']);
        Route::get('/owner/produksi', [OwnerController::class, 'produksi']);
        Route::put('/owner/target', [OwnerController::class, 'setTarget']);

        Route::get('/owner/keuangan', [OwnerLaporanController::class, 'keuangan']);
        Route::post('/owner/pengeluaran', [OwnerLaporanController::class, 'catatPengeluaran']);
        Route::get('/owner/laporan', [OwnerLaporanController::class, 'laporan']);

        Route::get('/owner/karyawan', [KaryawanController::class, 'index']);
        Route::post('/owner/karyawan', [KaryawanController::class, 'store']);
        Route::patch('/owner/karyawan/{id}/status', [KaryawanController::class, 'ubahStatus']);
        Route::put('/owner/karyawan/{id}/kata-sandi', [KaryawanController::class, 'resetKataSandi']);
        Route::delete('/owner/karyawan/{id}', [KaryawanController::class, 'hapus']);

        Route::get('/owner/inventaris', [InventarisController::class, 'index']);
        Route::post('/owner/inventaris/bahan', [InventarisController::class, 'simpanBahan']);
        Route::put('/owner/inventaris/bahan/{id}', [InventarisController::class, 'ubahBahan']);
        Route::delete('/owner/inventaris/bahan/{id}', [InventarisController::class, 'nonaktifkanBahan']);
        Route::post('/owner/inventaris/aset', [InventarisController::class, 'simpanAset']);
        Route::put('/owner/inventaris/aset/{id}', [InventarisController::class, 'ubahAset']);
        Route::delete('/owner/inventaris/aset/{id}', [InventarisController::class, 'nonaktifkanAset']);

        Route::get('/owner/cs', [OwnerOrderController::class, 'daftarCs']);
        Route::post('/owner/pesanan/{pesanan}/pindah', [OwnerOrderController::class, 'pindah']);
    });
});
