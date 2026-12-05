-- 002: Inventaris Owner tersambung ke database
--  1) aset_tetap          : mesin dan aset operasional (mesin jahit, mesin obras, dst.)
--  2) riwayat_inventaris  : catatan penambahan, perubahan data, dan penonaktifan
--                           (perubahan jumlah stok bahan tetap dicatat di transaksi_bahan)
-- Aman dijalankan ulang (IF NOT EXISTS). Tidak mengubah tabel yang sudah ada.

CREATE TABLE IF NOT EXISTS `aset_tetap` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `jumlah` int NOT NULL DEFAULT 1,
  `satuan` varchar(20) NOT NULL DEFAULT 'unit',
  `lokasi` varchar(100) NOT NULL DEFAULT '',
  `kondisi` enum('BAIK','PERLU_SERVIS','RUSAK') NOT NULL DEFAULT 'BAIK',
  `keterangan` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aset_aktif` (`aktif`),
  CONSTRAINT `chk_aset_jumlah` CHECK (`jumlah` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `riwayat_inventaris` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `jenis` enum('BAHAN','ASET') NOT NULL,
  `item_id` bigint NOT NULL,
  `item_nama` varchar(160) NOT NULL,
  `aktivitas` varchar(40) NOT NULL,
  `sebelum` varchar(255) DEFAULT NULL,
  `sesudah` varchar(255) DEFAULT NULL,
  `alasan` varchar(255) NOT NULL,
  `dicatat_oleh` bigint DEFAULT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_riwayat_inventaris_waktu` (`waktu`),
  CONSTRAINT `riwayat_inventaris_ibfk_1` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
