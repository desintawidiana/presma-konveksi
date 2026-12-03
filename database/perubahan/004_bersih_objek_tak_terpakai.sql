-- 004: Pembersihan objek database yang tidak dipakai aplikasi.
-- Hasil audit: tidak ada kode (controller, JS, view) yang membaca atau menulis objek-objek ini.
--   * kebutuhan_bahan, v_kebutuhan_bahan, v_kekurangan_bahan
--       fitur "kebutuhan bahan per Work Order" tidak pernah dibuat di aplikasi; tabel tidak pernah terisi.
--   * v_ringkasan_keuangan, v_laporan_bulanan, v_transaksi_keuangan, v_transaksi_pembayaran
--       hanya dipakai endpoint generik /api/laporan/{nama} yang tidak dipanggil halaman mana pun;
--       halaman Keuangan dan Laporan Owner menghitung langsung lewat OwnerLaporanController.
-- Urutan DROP mengikuti ketergantungan (view yang bergantung pada view lain dihapus lebih dulu).
-- SEBELUM MENJALANKAN: ekspor cadangan database (phpMyAdmin > Export), dan pastikan
--   SELECT COUNT(*) FROM kebutuhan_bahan;   -- hasilnya harus 0

DROP VIEW IF EXISTS `v_laporan_bulanan`;
DROP VIEW IF EXISTS `v_ringkasan_keuangan`;
DROP VIEW IF EXISTS `v_transaksi_keuangan`;
DROP VIEW IF EXISTS `v_transaksi_pembayaran`;
DROP VIEW IF EXISTS `v_kekurangan_bahan`;
DROP VIEW IF EXISTS `v_kebutuhan_bahan`;
DROP TABLE IF EXISTS `kebutuhan_bahan`;
