-- 005: Riwayat notifikasi dengan waktu.
-- Notifikasi dihitung dari view v_notifikasi (kondisi data saat ini). Agar tidak hilang tanpa jejak,
-- setiap kemunculan dicatat di tabel `notifikasi`:
--   dibuat_pada  = saat pertama kali terdeteksi sistem
--   selesai_pada = saat kondisinya tidak lagi berlaku (NULL = masih aktif)
-- Bila isi pesan berubah (mis. sisa stok), catatan lama ditutup dan dibuat catatan baru.
-- Catatan yang sudah selesai disimpan 90 hari, lalu dibersihkan otomatis.
-- `notifikasi_dibaca` diganti: status dibaca kini menunjuk ke catatan notifikasi per pengguna.
-- (Data uji lama di notifikasi_dibaca ikut terhapus, tidak masalah.)

DROP TABLE IF EXISTS `notifikasi_dibaca`;

CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `jenis` varchar(40) NOT NULL,
  `ref_id` bigint NOT NULL,
  `untuk_peran` varchar(40) NOT NULL,
  `pesan` varchar(500) NOT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `selesai_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notifikasi_terbuka` (`jenis`,`ref_id`,`selesai_pada`),
  KEY `idx_notifikasi_dibuat` (`dibuat_pada`),
  KEY `idx_notifikasi_selesai` (`selesai_pada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `notifikasi_dibaca` (
  `pengguna_id` bigint NOT NULL,
  `notifikasi_id` bigint NOT NULL,
  `dibaca_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pengguna_id`,`notifikasi_id`),
  KEY `idx_dibaca_notifikasi` (`notifikasi_id`),
  CONSTRAINT `notifikasi_dibaca_ibfk_1` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifikasi_dibaca_ibfk_2` FOREIGN KEY (`notifikasi_id`) REFERENCES `notifikasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
