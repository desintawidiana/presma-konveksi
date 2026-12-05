<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PresmaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tahap_produksi')->insertOrIgnore([
            ['nama' => 'Order Diterima', 'urutan' => 1],
            ['nama' => 'Persiapan/Pembelian Bahan', 'urutan' => 2],
            ['nama' => 'Cutting', 'urutan' => 3],
            ['nama' => 'Jahit/Bordir/Sablon', 'urutan' => 4],
            ['nama' => 'Finishing', 'urutan' => 5],
            ['nama' => 'QC', 'urutan' => 6],
            ['nama' => 'Packing', 'urutan' => 7],
            ['nama' => 'Selesai', 'urutan' => 8],
        ]);

        DB::table('pengguna')->insertOrIgnore([
            [
                'id' => 1,
                'nama' => 'Owner Presma Konveksi',
                'username' => 'owner@presmakonveksi.com',
                'no_telepon' => '087738974108',
                'kata_sandi_hash' => '$2y$12$E0SpURDpYYNNV60VEG4LruidSZhPv.NHvDBrcsEClt/7TwQjYV1Ce',
                'peran' => 'OWNER',
                'aktif' => true,
            ],
            [
                'id' => 2,
                'nama' => 'CS1',
                'username' => 'cs.order@presmakonveksi.com',
                'no_telepon' => null,
                'kata_sandi_hash' => '$2y$12$avD7VtshdydgKlJxwzmNd.WhQljTpLqQb2ytQwmTBg00rxJAMZKgC',
                'peran' => 'CS',
                'aktif' => true,
            ],
            [
                'id' => 3,
                'nama' => 'Produksi Presma',
                'username' => 'produksi.spv@presmakonveksi.com',
                'no_telepon' => null,
                'kata_sandi_hash' => '$2y$12$DBMn/P.2GgO7Py.5llrKdOLRbBH/wFvttLDCtPcnqYrkXXUQQKhRu',
                'peran' => 'PRODUKSI',
                'aktif' => true,
            ],
        ]);

        // Reset sequence ID PostgreSQL agar tidak bentrok saat insert data baru
        DB::statement("SELECT setval(pg_get_serial_sequence('pengguna', 'id'), COALESCE(MAX(id), 1)) FROM pengguna");
    }
}
