import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Halaman umum dan CS (dimuat layout/cs.blade.php)
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/cs/cs.css',
                'resources/js/cs/cs.js',

                // Halaman login
                'resources/css/auth/login.css',
                'resources/js/auth/login.js',

                // Layout Owner (layout/owner.blade.php dan layout/owner-order.blade.php)
                'resources/css/owner/owner.css',
                'resources/js/owner/owner.js',
                'resources/css/tracking.css',
                'resources/css/cs/order.css',
                'resources/js/cs/order.js',

                // Halaman Owner (dimuat per halaman lewat @vite di view-nya)
                'resources/css/owner/inventaris.css',
                'resources/js/owner/inventaris.js',
                'resources/css/owner/karyawan.css',
                'resources/js/owner/karyawan.js',
                'resources/css/owner/keuangan.css',
                'resources/js/owner/keuangan.js',
                'resources/css/owner/laporan.css',
                'resources/js/owner/laporan.js',
                'resources/css/owner/produksi.css',
                'resources/css/owner/profil.css',
                'resources/js/owner/order.js',

                // Notifikasi (lonceng header + halaman) untuk semua peran
                'resources/css/notifikasi.css',
                'resources/js/notifikasi.js',

                // Layout Produksi (layout/produksi.blade.php)
                'resources/css/produksi/produksi.css',
                'resources/js/produksi/produksi.js',
            ],
            refresh: true,
        }),
    ],
});
