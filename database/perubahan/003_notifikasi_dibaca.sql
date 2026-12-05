-- 003: Status "sudah dibaca" notifikasi disimpan di database (per pengguna).
-- Notifikasi sendiri dihitung dari view v_notifikasi (kondisi data saat ini), jadi
-- tabel ini hanya mencatat notifikasi mana yang sudah dibaca oleh siapa.
-- pesan_hash = md5(isi pesan): jika isi pesan berubah (mis. sisa stok berubah),
-- notifikasi muncul lagi sebagai belum dibaca.
-- Aman dijalankan ulang (IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS `notifikasi_dibaca` (
  `pengguna_id` bigint NOT NULL,
  `jenis` varchar(40) NOT NULL,
  `ref_id` bigint NOT NULL,
  `pesan_hash` char(32) NOT NULL,
  `dibaca_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pengguna_id`,`jenis`,`ref_id`),
  CONSTRAINT `notifikasi_dibaca_ibfk_1` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
