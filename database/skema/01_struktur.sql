
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `aset_tetap` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `satuan` varchar(20) NOT NULL DEFAULT 'unit',
  `lokasi` varchar(100) NOT NULL DEFAULT '',
  `kondisi` enum('BAIK','PERLU_SERVIS','RUSAK') NOT NULL DEFAULT 'BAIK',
  `keterangan` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aset_aktif` (`aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bahan_baku` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `jenis_bahan` varchar(50) DEFAULT NULL,
  `warna` varchar(50) NOT NULL DEFAULT '',
  `satuan` varchar(20) NOT NULL DEFAULT 'meter',
  `lokasi` varchar(50) DEFAULT NULL,
  `stok_minimum` decimal(12,2) NOT NULL DEFAULT '0.00',
  `penting` tinyint(1) NOT NULL DEFAULT '1',
  `supplier_id` bigint DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `bahan_unik` (`nama`,`warna`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `bahan_baku_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bahan_kategori` (
  `bahan_id` bigint NOT NULL,
  `kategori` enum('PERSIAPAN','CUTTING','JAHIT','BORDIR','SABLON','FINISHING','QC','PACKING','UMUM') NOT NULL,
  PRIMARY KEY (`bahan_id`,`kategori`),
  CONSTRAINT `fk_bahan_kategori_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `bahan_baku` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_desain` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint NOT NULL,
  `nama_file` varchar(200) NOT NULL,
  `lokasi_file` varchar(500) NOT NULL,
  `diunggah_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pesanan_id` (`pesanan_id`),
  CONSTRAINT `file_desain_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint NOT NULL,
  `nomor_invoice` varchar(30) NOT NULL DEFAULT '',
  `deskripsi_produk` varchar(255) NOT NULL DEFAULT '',
  `diskon` decimal(14,2) NOT NULL DEFAULT '0.00',
  `biaya_tambahan` decimal(14,2) NOT NULL DEFAULT '0.00',
  `tanggal_invoice` date NOT NULL DEFAULT (curdate()),
  `dibuat_oleh` bigint DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pesanan_id` (`pesanan_id`),
  UNIQUE KEY `nomor_invoice` (`nomor_invoice`),
  KEY `dibuat_oleh` (`dibuat_oleh`),
  CONSTRAINT `invoice_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  CONSTRAINT `invoice_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `invoice_sebelum_insert` BEFORE INSERT ON `invoice` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_kode VARCHAR(30);
  DECLARE v_harga DECIMAL(14,2);
  DECLARE v_deskripsi VARCHAR(255);
  DECLARE v_jumlah INT;

  SELECT p.status_order, CONCAT(p.id, '_', p.hp_4_digit), p.harga_satuan,
         UPPER(CONCAT(p.jenis_produk, COALESCE(CONCAT(' - ', s.bahan), '')))
    INTO v_status, v_kode, v_harga, v_deskripsi
    FROM pesanan p LEFT JOIN spesifikasi_pesanan s ON s.pesanan_id = p.id
   WHERE p.id = NEW.pesanan_id;
  SELECT COALESCE(SUM(jumlah), 0) INTO v_jumlah FROM ukuran_pesanan WHERE pesanan_id = NEW.pesanan_id;

  IF v_status <> 'DIKONFIRMASI' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invoice hanya bisa dibuat untuk order yang sudah DIKONFIRMASI';
  END IF;
  IF v_harga IS NULL OR v_jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lengkapi harga satuan dan rincian ukuran/jumlah sebelum membuat invoice';
  END IF;
  IF NEW.diskon > v_harga * v_jumlah THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Diskon tidak boleh melebihi subtotal order';
  END IF;
  SET NEW.nomor_invoice = v_kode;
  SET NEW.deskripsi_produk = v_deskripsi;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `invoice_sebelum_delete` BEFORE DELETE ON `invoice` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM pembayaran WHERE pesanan_id = OLD.pesanan_id)
     OR EXISTS (SELECT 1 FROM work_order WHERE pesanan_id = OLD.pesanan_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invoice tidak dapat dibatalkan karena sudah ada pembayaran atau Work Order';
  END IF;
  CALL catat_perubahan('invoice', OLD.pesanan_id, 'invoice.DIBATALKAN', OLD.nomor_invoice, NULL);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifikasi` (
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
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifikasi_dibaca` (
  `pengguna_id` bigint NOT NULL,
  `notifikasi_id` bigint NOT NULL,
  `dibaca_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pengguna_id`,`notifikasi_id`),
  KEY `idx_dibaca_notifikasi` (`notifikasi_id`),
  CONSTRAINT `notifikasi_dibaca_ibfk_1` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifikasi_dibaca_ibfk_2` FOREIGN KEY (`notifikasi_id`) REFERENCES `notifikasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pelanggan` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `no_whatsapp` varchar(20) NOT NULL,
  `hp_4_digit` char(4) GENERATED ALWAYS AS (right(`no_whatsapp`,4)) STORED,
  `instansi` varchar(200) DEFAULT NULL,
  `sumber_informasi` enum('REKOMENDASI_TEMAN','INSTAGRAM','TIKTOK','IKLAN','FACEBOOK','LAINNYA') DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_whatsapp` (`no_whatsapp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pelanggan_sebelum_insert` BEFORE INSERT ON `pelanggan` FOR EACH ROW BEGIN
  SET NEW.no_whatsapp = normalisasi_hp(NEW.no_whatsapp);
  IF NEW.no_whatsapp NOT REGEXP '^62[0-9]{8,13}$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nomor WhatsApp tidak valid (contoh: 085732240729)';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pelanggan_sebelum_update` BEFORE UPDATE ON `pelanggan` FOR EACH ROW BEGIN
  SET NEW.no_whatsapp = normalisasi_hp(NEW.no_whatsapp);
  IF NEW.no_whatsapp NOT REGEXP '^62[0-9]{8,13}$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nomor WhatsApp tidak valid (contoh: 085732240729)';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembayaran` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint NOT NULL,
  `invoice_id` bigint DEFAULT NULL,
  `jenis` enum('DP','PELUNASAN') NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `tanggal_bayar` date NOT NULL DEFAULT (curdate()),
  `metode` enum('TRANSFER','TUNAI','QRIS','LAINNYA') NOT NULL DEFAULT 'TRANSFER',
  `keterangan` varchar(255) DEFAULT NULL,
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `dicatat_oleh` bigint DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pembayaran_pesanan_idx` (`pesanan_id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `dicatat_oleh` (`dicatat_oleh`),
  CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`),
  CONSTRAINT `pembayaran_ibfk_3` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembayaran_sebelum_insert` BEFORE INSERT ON `pembayaran` FOR EACH ROW BEGIN
  DECLARE v_lock BIGINT;
  DECLARE v_status VARCHAR(20);
  DECLARE v_invoice BIGINT;
  DECLARE v_total DECIMAL(14,2);
  DECLARE v_bayar DECIMAL(14,2);

  
  SELECT id, status_order INTO v_lock, v_status FROM pesanan WHERE id = NEW.pesanan_id FOR UPDATE;
  SELECT id INTO v_invoice FROM invoice WHERE pesanan_id = NEW.pesanan_id;
  IF v_invoice IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pembayaran hanya bisa dicatat setelah invoice dibuat';
  END IF;
  IF v_status = 'BATAL' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order BATAL tidak dapat menerima pembayaran baru';
  END IF;
  SET NEW.invoice_id = v_invoice;

  
  
  SELECT COALESCE(SUM(jumlah), 0) INTO v_bayar FROM pembayaran WHERE pesanan_id = NEW.pesanan_id LOCK IN SHARE MODE;
  SELECT total_pembayaran INTO v_total FROM v_pembayaran_order WHERE pesanan_id = NEW.pesanan_id;
  IF v_bayar + NEW.jumlah > v_total THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pembayaran melebihi total tagihan order';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembayaran_sebelum_update` BEFORE UPDATE ON `pembayaran` FOR EACH ROW BEGIN
  DECLARE v_lock BIGINT;
  DECLARE v_total DECIMAL(14,2);
  DECLARE v_lain DECIMAL(14,2);

  SELECT id INTO v_lock FROM pesanan WHERE id = OLD.pesanan_id FOR UPDATE;
  SET NEW.pesanan_id = OLD.pesanan_id;
  SET NEW.invoice_id = OLD.invoice_id;

  SELECT total_pembayaran INTO v_total FROM v_pembayaran_order WHERE pesanan_id = OLD.pesanan_id;
  SELECT COALESCE(SUM(jumlah), 0) INTO v_lain FROM pembayaran WHERE pesanan_id = OLD.pesanan_id AND id <> OLD.id LOCK IN SHARE MODE;
  IF v_lain + NEW.jumlah > v_total THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Koreksi pembayaran melebihi total tagihan order';
  END IF;

  IF NOT (NEW.jumlah        <=> OLD.jumlah)        THEN CALL catat_perubahan('pembayaran', OLD.pesanan_id, CONCAT('pembayaran_', OLD.id, '.jumlah'),        OLD.jumlah,        NEW.jumlah);        END IF;
  IF NOT (NEW.jenis         <=> OLD.jenis)         THEN CALL catat_perubahan('pembayaran', OLD.pesanan_id, CONCAT('pembayaran_', OLD.id, '.jenis'),         OLD.jenis,         NEW.jenis);         END IF;
  IF NOT (NEW.tanggal_bayar <=> OLD.tanggal_bayar) THEN CALL catat_perubahan('pembayaran', OLD.pesanan_id, CONCAT('pembayaran_', OLD.id, '.tanggal_bayar'), OLD.tanggal_bayar, NEW.tanggal_bayar); END IF;
  IF NOT (NEW.metode        <=> OLD.metode)        THEN CALL catat_perubahan('pembayaran', OLD.pesanan_id, CONCAT('pembayaran_', OLD.id, '.metode'),        OLD.metode,        NEW.metode);        END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembayaran_sebelum_delete` BEFORE DELETE ON `pembayaran` FOR EACH ROW BEGIN
  DECLARE v_lock BIGINT;
  SELECT id INTO v_lock FROM pesanan WHERE id = OLD.pesanan_id FOR UPDATE;
  CALL catat_perubahan('pembayaran', OLD.pesanan_id, CONCAT('pembayaran_', OLD.id, '.DIHAPUS'),
                       CONCAT(OLD.jenis, ' ', OLD.jumlah), NULL);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembelian` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `supplier_id` bigint DEFAULT NULL,
  `pesanan_id` bigint DEFAULT NULL,
  `tanggal` date NOT NULL DEFAULT (curdate()),
  `status` enum('DIAJUKAN','DISETUJUI','DITOLAK','DITERIMA') NOT NULL DEFAULT 'DIAJUKAN',
  `tanggal_diterima` date DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `diajukan_oleh` bigint DEFAULT NULL,
  `disetujui_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `pesanan_id` (`pesanan_id`),
  KEY `diajukan_oleh` (`diajukan_oleh`),
  KEY `disetujui_oleh` (`disetujui_oleh`),
  CONSTRAINT `pembelian_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`),
  CONSTRAINT `pembelian_ibfk_2` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  CONSTRAINT `pembelian_ibfk_3` FOREIGN KEY (`diajukan_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `pembelian_ibfk_4` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembelian_sebelum_update` BEFORE UPDATE ON `pembelian` FOR EACH ROW BEGIN
  IF NEW.status <> OLD.status THEN
    IF NOT ((OLD.status = 'DIAJUKAN' AND NEW.status IN ('DISETUJUI', 'DITOLAK'))
         OR (OLD.status = 'DISETUJUI' AND NEW.status IN ('DITERIMA', 'DITOLAK'))) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Alur status pembelian: DIAJUKAN > DISETUJUI > DITERIMA (atau DITOLAK). DITERIMA dan DITOLAK bersifat final';
    END IF;
    IF NEW.status = 'DISETUJUI' THEN
      SET NEW.disetujui_oleh = COALESCE(NEW.disetujui_oleh, @id_pengguna);
    ELSEIF NEW.status = 'DITERIMA' THEN
      IF NOT EXISTS (SELECT 1 FROM pembelian_item WHERE pembelian_id = OLD.id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pembelian belum memiliki item bahan';
      END IF;
      SET NEW.tanggal_diterima = CURDATE();
      
      UPDATE pembelian_item SET jumlah_diterima = COALESCE(jumlah_diterima, jumlah) WHERE pembelian_id = OLD.id;
      
      INSERT INTO transaksi_bahan(bahan_id, jenis, jumlah, pembelian_item_id, keterangan, dicatat_oleh)
      SELECT bahan_id, 'MASUK', jumlah_diterima, id, CONCAT('Pembelian #', OLD.id), @id_pengguna
        FROM pembelian_item WHERE pembelian_id = OLD.id AND jumlah_diterima > 0;
    END IF;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pembelian_item` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pembelian_id` bigint NOT NULL,
  `bahan_id` bigint NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `jumlah_diterima` decimal(12,2) DEFAULT NULL,
  `harga_satuan` decimal(14,4) NOT NULL,
  `kategori_penggunaan` enum('PERSIAPAN','CUTTING','JAHIT','BORDIR','SABLON','FINISHING','QC','PACKING','UMUM') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pembelian_id` (`pembelian_id`),
  KEY `bahan_id` (`bahan_id`),
  CONSTRAINT `pembelian_item_ibfk_1` FOREIGN KEY (`pembelian_id`) REFERENCES `pembelian` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pembelian_item_ibfk_2` FOREIGN KEY (`bahan_id`) REFERENCES `bahan_baku` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembelian_item_sebelum_insert` BEFORE INSERT ON `pembelian_item` FOR EACH ROW BEGIN
  CALL cek_pembelian_terbuka(NEW.pembelian_id);
  SET NEW.jumlah_diterima = NULL;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembelian_item_sebelum_update` BEFORE UPDATE ON `pembelian_item` FOR EACH ROW BEGIN
  DECLARE v_status VARCHAR(20);
  SELECT status INTO v_status FROM pembelian WHERE id = OLD.pembelian_id;
  IF v_status <> 'DIAJUKAN' AND (NOT (NEW.pembelian_id <=> OLD.pembelian_id) OR NOT (NEW.bahan_id <=> OLD.bahan_id)
                                 OR NOT (NEW.jumlah <=> OLD.jumlah) OR NOT (NEW.harga_satuan <=> OLD.harga_satuan)) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item pembelian hanya bisa diubah saat status DIAJUKAN';
  END IF;
  IF NOT (NEW.jumlah_diterima <=> OLD.jumlah_diterima) AND v_status <> 'DISETUJUI' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah diterima hanya bisa diisi saat pembelian berstatus DISETUJUI';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pembelian_item_sebelum_delete` BEFORE DELETE ON `pembelian_item` FOR EACH ROW BEGIN
  CALL cek_pembelian_terbuka(OLD.pembelian_id);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengeluaran_lain` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL DEFAULT (curdate()),
  `kategori` enum('PRODUKSI','VENDOR','OPERASIONAL','GAJI','LAINNYA') NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `pesanan_id` bigint DEFAULT NULL,
  `dicatat_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pesanan_id` (`pesanan_id`),
  KEY `dicatat_oleh` (`dicatat_oleh`),
  CONSTRAINT `pengeluaran_lain_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  CONSTRAINT `pengeluaran_lain_ibfk_2` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `no_telepon` varchar(30) DEFAULT NULL,
  `kata_sandi_hash` varchar(255) NOT NULL,
  `peran` set('OWNER','CS','PRODUKSI') NOT NULL DEFAULT 'CS',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pesanan` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pelanggan_id` bigint NOT NULL,
  `hp_4_digit` char(4) NOT NULL DEFAULT '',
  `kode_tracking` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
  `instansi` varchar(200) DEFAULT NULL,
  `jenis_produk` enum('Korsa','Vest','Kaos','Polo','Jaket','Topi','Celana/Rok','Scrub','Makloon','Ganci','Lanyard','ID CARD','Jersey','Workshirt','Lainnya') NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `harga_satuan` decimal(14,2) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status_order` enum('BARU','DIKONFIRMASI','BATAL') NOT NULL DEFAULT 'BARU',
  `ditangani_oleh` bigint DEFAULT NULL,
  `tahap_saat_ini` varchar(40) NOT NULL DEFAULT 'Order Diterima',
  `dibuat_dari` enum('FORM_CUSTOMER','CS') NOT NULL DEFAULT 'FORM_CUSTOMER',
  `selesai_pada` datetime DEFAULT NULL,
  `catatan_internal` text,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_tracking` (`kode_tracking`),
  KEY `pesanan_status_idx` (`status_order`,`tahap_saat_ini`),
  KEY `pesanan_deadline_idx` (`deadline`),
  KEY `pelanggan_id` (`pelanggan_id`),
  KEY `fk_pesanan_tahap` (`tahap_saat_ini`),
  KEY `pesanan_ditangani_oleh_idx` (`ditangani_oleh`),
  CONSTRAINT `fk_pesanan_tahap` FOREIGN KEY (`tahap_saat_ini`) REFERENCES `tahap_produksi` (`nama`),
  CONSTRAINT `pesanan_ditangani_oleh_fk` FOREIGN KEY (`ditangani_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pesanan_sebelum_insert` BEFORE INSERT ON `pesanan` FOR EACH ROW BEGIN
  
  SET NEW.hp_4_digit = (SELECT hp_4_digit FROM pelanggan WHERE id = NEW.pelanggan_id);
  IF NEW.instansi IS NULL THEN
    SET NEW.instansi = (SELECT instansi FROM pelanggan WHERE id = NEW.pelanggan_id);
  END IF;
  
  
  IF NEW.kode_tracking IS NULL OR NEW.kode_tracking = '' THEN
    SET NEW.kode_tracking = LOWER(SUBSTRING(SHA2(CONCAT(UUID(), RAND(), NOW(6), CONNECTION_ID(), NEW.pelanggan_id), 256), 1, 32));
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `pesanan_sebelum_update` BEFORE UPDATE ON `pesanan` FOR EACH ROW BEGIN
  DECLARE v_urut_lama TINYINT;
  DECLARE v_urut_baru TINYINT;
  DECLARE v_qc VARCHAR(10);

  
  SET NEW.hp_4_digit = OLD.hp_4_digit;
  SET NEW.kode_tracking = OLD.kode_tracking;

  
  IF NOT (NEW.harga_satuan <=> OLD.harga_satuan) THEN
    CALL cek_order_belum_diinvoice(OLD.id);
  END IF;

  
  IF NEW.status_order = 'DIKONFIRMASI' AND OLD.status_order <> 'DIKONFIRMASI' AND NEW.ditangani_oleh IS NULL THEN
    SET NEW.ditangani_oleh = @id_pengguna;
  END IF;

  
  IF NOT (NEW.jenis_produk <=> OLD.jenis_produk) THEN CALL catat_perubahan('pesanan', OLD.id, 'jenis_produk', OLD.jenis_produk, NEW.jenis_produk); END IF;
  IF NOT (NEW.keterangan   <=> OLD.keterangan)   THEN CALL catat_perubahan('pesanan', OLD.id, 'keterangan',   OLD.keterangan,   NEW.keterangan);   END IF;
  IF NOT (NEW.harga_satuan <=> OLD.harga_satuan) THEN CALL catat_perubahan('pesanan', OLD.id, 'harga_satuan', OLD.harga_satuan, NEW.harga_satuan); END IF;
  IF NOT (NEW.deadline     <=> OLD.deadline)     THEN CALL catat_perubahan('pesanan', OLD.id, 'deadline',     OLD.deadline,     NEW.deadline);     END IF;
  IF NOT (NEW.status_order <=> OLD.status_order) THEN CALL catat_perubahan('pesanan', OLD.id, 'status_order', OLD.status_order, NEW.status_order); END IF;
  IF NOT (NEW.instansi     <=> OLD.instansi)     THEN CALL catat_perubahan('pesanan', OLD.id, 'instansi',     OLD.instansi,     NEW.instansi);     END IF;
  IF NOT (NEW.ditangani_oleh <=> OLD.ditangani_oleh) THEN CALL catat_perubahan('pesanan', OLD.id, 'ditangani_oleh', OLD.ditangani_oleh, NEW.ditangani_oleh); END IF;

  
  IF NEW.tahap_saat_ini <> OLD.tahap_saat_ini THEN
    IF NEW.status_order = 'BATAL' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order berstatus BATAL tidak dapat diproses produksi';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM work_order WHERE pesanan_id = OLD.id AND status_wo = 'DITERUSKAN') THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tahap produksi hanya bisa diubah setelah Work Order diteruskan ke Tim Produksi';
    END IF;
    
    IF NEW.tahap_saat_ini IN ('Packing', 'Selesai') THEN
      SELECT q.hasil INTO v_qc FROM qc q JOIN work_order w ON w.id = q.work_order_id
       WHERE w.pesanan_id = OLD.id ORDER BY q.id DESC LIMIT 1;
      IF v_qc IS NULL OR v_qc <> 'LOLOS' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Packing/Selesai hanya bisa setelah hasil QC terakhir LOLOS';
      END IF;
    END IF;
    SELECT urutan INTO v_urut_lama FROM tahap_produksi WHERE nama = OLD.tahap_saat_ini;
    SELECT urutan INTO v_urut_baru FROM tahap_produksi WHERE nama = NEW.tahap_saat_ini;
    IF v_urut_baru IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tahap produksi tidak dikenal (lihat tabel tahap_produksi)';
    END IF;
    INSERT INTO riwayat_tahap(pesanan_id, tahap_sebelumnya, tahap_baru, mundur, catatan, penanggung_jawab, diubah_oleh)
    VALUES (OLD.id, OLD.tahap_saat_ini, NEW.tahap_saat_ini, v_urut_baru < v_urut_lama, @catatan, @penanggung_jawab, @id_pengguna);
    IF NEW.tahap_saat_ini = 'Selesai' THEN
      SET NEW.selesai_pada = NOW();
    ELSE
      SET NEW.selesai_pada = NULL;
    END IF;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `work_order_id` bigint NOT NULL,
  `hasil` enum('LOLOS','REVISI') NOT NULL,
  `catatan` text,
  `kembali_ke_tahap` varchar(40) DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dicatat_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `work_order_id` (`work_order_id`),
  KEY `dicatat_oleh` (`dicatat_oleh`),
  KEY `fk_qc_tahap` (`kembali_ke_tahap`),
  CONSTRAINT `fk_qc_tahap` FOREIGN KEY (`kembali_ke_tahap`) REFERENCES `tahap_produksi` (`nama`),
  CONSTRAINT `qc_ibfk_1` FOREIGN KEY (`work_order_id`) REFERENCES `work_order` (`id`),
  CONSTRAINT `qc_ibfk_2` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `qc_setelah_insert` AFTER INSERT ON `qc` FOR EACH ROW BEGIN
  DECLARE v_pesanan BIGINT;
  DECLARE v_tahap VARCHAR(40);
  DECLARE v_urut_kembali TINYINT;
  DECLARE v_urut_qc TINYINT;
  DECLARE v_user_lama BIGINT;
  DECLARE v_catatan_lama TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    SET @id_pengguna = v_user_lama;
    SET @catatan = v_catatan_lama;
    RESIGNAL;
  END;
  SET v_user_lama = @id_pengguna;
  SET v_catatan_lama = @catatan;

  SELECT p.id, p.tahap_saat_ini INTO v_pesanan, v_tahap
    FROM work_order w JOIN pesanan p ON p.id = w.pesanan_id WHERE w.id = NEW.work_order_id;
  IF v_tahap <> 'QC' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'QC hanya bisa dicatat saat order berada di tahap QC';
  END IF;
  IF NEW.hasil = 'REVISI' THEN
    IF NEW.kembali_ke_tahap IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Revisi QC wajib menentukan tahap tujuan';
    END IF;
    SELECT urutan INTO v_urut_kembali FROM tahap_produksi WHERE nama = NEW.kembali_ke_tahap;
    SELECT urutan INTO v_urut_qc FROM tahap_produksi WHERE nama = 'QC';
    IF v_urut_kembali >= v_urut_qc THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Revisi QC harus kembali ke tahap SEBELUM QC';
    END IF;
  END IF;

  SET @id_pengguna = COALESCE(NEW.dicatat_oleh, @id_pengguna);
  SET @catatan = CONCAT('QC ', NEW.hasil, IF(NEW.catatan IS NULL, '', CONCAT(': ', NEW.catatan)));
  IF NEW.hasil = 'LOLOS' THEN
    UPDATE pesanan SET tahap_saat_ini = 'Packing' WHERE id = v_pesanan;
  ELSE
    UPDATE pesanan SET tahap_saat_ini = NEW.kembali_ke_tahap WHERE id = v_pesanan;
  END IF;
  SET @id_pengguna = v_user_lama;
  SET @catatan = v_catatan_lama;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_inventaris` (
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
  KEY `riwayat_inventaris_ibfk_1` (`dicatat_oleh`),
  CONSTRAINT `riwayat_inventaris_ibfk_1` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_perubahan` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama_tabel` varchar(50) NOT NULL,
  `id_data` bigint NOT NULL,
  `kolom` varchar(50) NOT NULL,
  `nilai_lama` text,
  `nilai_baru` text,
  `diubah_oleh` bigint DEFAULT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `riwayat_perubahan_idx` (`nama_tabel`,`id_data`),
  KEY `diubah_oleh` (`diubah_oleh`),
  CONSTRAINT `riwayat_perubahan_ibfk_1` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_tahap` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint NOT NULL,
  `tahap_sebelumnya` varchar(40) NOT NULL,
  `tahap_baru` varchar(40) NOT NULL,
  `mundur` tinyint(1) NOT NULL DEFAULT '0',
  `catatan` text,
  `penanggung_jawab` varchar(100) DEFAULT NULL,
  `diubah_oleh` bigint DEFAULT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `riwayat_tahap_idx` (`pesanan_id`,`waktu`),
  KEY `diubah_oleh` (`diubah_oleh`),
  CONSTRAINT `riwayat_tahap_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `riwayat_tahap_ibfk_2` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `spesifikasi_pesanan` (
  `pesanan_id` bigint NOT NULL,
  `model_cuttingan` varchar(200) DEFAULT NULL,
  `lengan` enum('PANJANG','PENDEK') DEFAULT NULL,
  `status_desain` enum('SUDAH_ADA_FILE','DIBUATKAN_TIM') NOT NULL,
  `catatan_desain` text,
  `bahan` varchar(150) DEFAULT NULL,
  `warna` varchar(100) DEFAULT NULL,
  `pakai_lanyard` tinyint(1) NOT NULL DEFAULT '0',
  `pakai_id_card` tinyint(1) NOT NULL DEFAULT '0',
  `model_saku` text,
  `pakai_sablon` tinyint(1) NOT NULL DEFAULT '0',
  `pakai_bordir` tinyint(1) NOT NULL DEFAULT '0',
  `ket_bordir_sablon` text,
  `tambahan` text,
  `variasi_lain` text,
  PRIMARY KEY (`pesanan_id`),
  CONSTRAINT `spesifikasi_pesanan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `spesifikasi_sebelum_update` BEFORE UPDATE ON `spesifikasi_pesanan` FOR EACH ROW BEGIN
  IF NOT (NEW.model_cuttingan   <=> OLD.model_cuttingan)   THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'model_cuttingan',   OLD.model_cuttingan,   NEW.model_cuttingan);   END IF;
  IF NOT (NEW.lengan            <=> OLD.lengan)            THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'lengan',            OLD.lengan,            NEW.lengan);            END IF;
  IF NOT (NEW.status_desain     <=> OLD.status_desain)     THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'status_desain',     OLD.status_desain,     NEW.status_desain);     END IF;
  IF NOT (NEW.bahan             <=> OLD.bahan)             THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'bahan',             OLD.bahan,             NEW.bahan);             END IF;
  IF NOT (NEW.warna             <=> OLD.warna)             THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'warna',             OLD.warna,             NEW.warna);             END IF;
  IF NOT (NEW.pakai_lanyard     <=> OLD.pakai_lanyard)     THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'pakai_lanyard',     OLD.pakai_lanyard,     NEW.pakai_lanyard);     END IF;
  IF NOT (NEW.pakai_id_card     <=> OLD.pakai_id_card)     THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'pakai_id_card',     OLD.pakai_id_card,     NEW.pakai_id_card);     END IF;
  IF NOT (NEW.model_saku        <=> OLD.model_saku)        THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'model_saku',        OLD.model_saku,        NEW.model_saku);        END IF;
  IF NOT (NEW.pakai_sablon      <=> OLD.pakai_sablon)      THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'pakai_sablon',      OLD.pakai_sablon,      NEW.pakai_sablon);      END IF;
  IF NOT (NEW.pakai_bordir      <=> OLD.pakai_bordir)      THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'pakai_bordir',      OLD.pakai_bordir,      NEW.pakai_bordir);      END IF;
  IF NOT (NEW.ket_bordir_sablon <=> OLD.ket_bordir_sablon) THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'ket_bordir_sablon', OLD.ket_bordir_sablon, NEW.ket_bordir_sablon); END IF;
  IF NOT (NEW.tambahan          <=> OLD.tambahan)          THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'tambahan',          OLD.tambahan,          NEW.tambahan);          END IF;
  IF NOT (NEW.variasi_lain      <=> OLD.variasi_lain)      THEN CALL catat_perubahan('spesifikasi_pesanan', OLD.pesanan_id, 'variasi_lain',      OLD.variasi_lain,      NEW.variasi_lain);      END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stok_opname` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `bahan_id` bigint NOT NULL,
  `tanggal` date NOT NULL DEFAULT (curdate()),
  `stok_sistem` decimal(12,2) DEFAULT NULL,
  `stok_fisik` decimal(12,2) NOT NULL,
  `selisih` decimal(12,2) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `dicatat_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bahan_id` (`bahan_id`),
  KEY `dicatat_oleh` (`dicatat_oleh`),
  CONSTRAINT `stok_opname_ibfk_1` FOREIGN KEY (`bahan_id`) REFERENCES `bahan_baku` (`id`),
  CONSTRAINT `stok_opname_ibfk_2` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `opname_sebelum_insert` BEFORE INSERT ON `stok_opname` FOR EACH ROW BEGIN
  DECLARE v_lock BIGINT;
  DECLARE v_sistem DECIMAL(12,2);
  SELECT id INTO v_lock FROM bahan_baku WHERE id = NEW.bahan_id FOR UPDATE;
  SELECT COALESCE(SUM(jumlah), 0) INTO v_sistem FROM transaksi_bahan WHERE bahan_id = NEW.bahan_id LOCK IN SHARE MODE;
  SET NEW.stok_sistem = v_sistem;
  SET NEW.selisih = NEW.stok_fisik - v_sistem;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `opname_setelah_insert` AFTER INSERT ON `stok_opname` FOR EACH ROW BEGIN
  IF NEW.selisih <> 0 THEN
    INSERT INTO transaksi_bahan(bahan_id, jenis, jumlah, stok_opname_id, keterangan, dicatat_oleh)
    VALUES (NEW.bahan_id, 'OPNAME', NEW.selisih, NEW.id, CONCAT('Stock opname ', NEW.tanggal), NEW.dicatat_oleh);
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `opname_sebelum_update` BEFORE UPDATE ON `stok_opname` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock opname tidak boleh diubah. Lakukan stock opname baru';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `opname_sebelum_delete` BEFORE DELETE ON `stok_opname` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock opname tidak boleh dihapus';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `kontak` varchar(50) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tahap_produksi` (
  `nama` varchar(40) NOT NULL,
  `urutan` tinyint NOT NULL,
  PRIMARY KEY (`nama`),
  UNIQUE KEY `urutan` (`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `target_bulanan` (
  `bulan` char(7) NOT NULL COMMENT 'format YYYY-MM',
  `target_pemasukan` decimal(14,2) NOT NULL,
  `diubah_oleh` bigint DEFAULT NULL,
  `diubah_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bulan`),
  KEY `target_bulanan_diubah_oleh` (`diubah_oleh`),
  CONSTRAINT `target_bulanan_pengguna_fk` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi_bahan` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `bahan_id` bigint NOT NULL,
  `jenis` enum('MASUK','KELUAR','PEMAKAIAN_WO','OPNAME','PENYESUAIAN') NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `work_order_id` bigint DEFAULT NULL,
  `pembelian_item_id` bigint DEFAULT NULL,
  `stok_opname_id` bigint DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `kategori_penggunaan` enum('PERSIAPAN','CUTTING','JAHIT','BORDIR','SABLON','FINISHING','QC','PACKING','UMUM') DEFAULT NULL,
  `dicatat_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pembelian_item_id` (`pembelian_item_id`),
  UNIQUE KEY `stok_opname_id` (`stok_opname_id`),
  KEY `transaksi_bahan_idx` (`bahan_id`),
  KEY `work_order_id` (`work_order_id`),
  KEY `dicatat_oleh` (`dicatat_oleh`),
  CONSTRAINT `fk_transaksi_opname` FOREIGN KEY (`stok_opname_id`) REFERENCES `stok_opname` (`id`),
  CONSTRAINT `fk_transaksi_pembelian_item` FOREIGN KEY (`pembelian_item_id`) REFERENCES `pembelian_item` (`id`),
  CONSTRAINT `transaksi_bahan_ibfk_1` FOREIGN KEY (`bahan_id`) REFERENCES `bahan_baku` (`id`),
  CONSTRAINT `transaksi_bahan_ibfk_2` FOREIGN KEY (`work_order_id`) REFERENCES `work_order` (`id`),
  CONSTRAINT `transaksi_bahan_ibfk_3` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `transaksi_sebelum_insert` BEFORE INSERT ON `transaksi_bahan` FOR EACH ROW BEGIN
  DECLARE v_lock BIGINT;
  DECLARE v_stok DECIMAL(12,2);
  DECLARE v_pesan VARCHAR(200);

  SELECT id INTO v_lock FROM bahan_baku WHERE id = NEW.bahan_id FOR UPDATE;

  IF NEW.jenis = 'PEMAKAIAN_WO' AND NEW.work_order_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pemakaian bahan harus mengacu ke Work Order';
  END IF;
  IF NEW.jenis = 'OPNAME' AND NEW.stok_opname_id IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi OPNAME harus mengacu ke data stok opname';
  END IF;
  IF NEW.jenis IN ('MASUK', 'KELUAR', 'PENYESUAIAN') AND NEW.pembelian_item_id IS NULL
     AND COALESCE(TRIM(NEW.keterangan), '') = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Isi keterangan sumber atau alasan transaksi stok';
  END IF;

  SELECT COALESCE(SUM(jumlah), 0) INTO v_stok FROM transaksi_bahan WHERE bahan_id = NEW.bahan_id LOCK IN SHARE MODE;
  IF v_stok + NEW.jumlah < 0 THEN
    SET v_pesan = CONCAT('Stok tidak mencukupi (tersedia ', v_stok, ', diminta ', ABS(NEW.jumlah), ')');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_pesan;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `transaksi_sebelum_update` BEFORE UPDATE ON `transaksi_bahan` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi stok tidak boleh diubah. Buat transaksi koreksi (PENYESUAIAN)';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `transaksi_sebelum_delete` BEFORE DELETE ON `transaksi_bahan` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi stok tidak boleh dihapus. Buat transaksi koreksi (PENYESUAIAN)';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ukuran_pesanan` (
  `pesanan_id` bigint NOT NULL,
  `ukuran` enum('XS','S','M','L','XL','2XL','3XL','4XL','5XL','6XL','TANPA_UKURAN') NOT NULL,
  `jumlah` int NOT NULL,
  PRIMARY KEY (`pesanan_id`,`ukuran`),
  CONSTRAINT `ukuran_pesanan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `ukuran_sebelum_insert` BEFORE INSERT ON `ukuran_pesanan` FOR EACH ROW BEGIN
  CALL cek_order_belum_diinvoice(NEW.pesanan_id);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `ukuran_sebelum_update` BEFORE UPDATE ON `ukuran_pesanan` FOR EACH ROW BEGIN
  IF NOT (NEW.jumlah <=> OLD.jumlah) OR NEW.ukuran <> OLD.ukuran OR NEW.pesanan_id <> OLD.pesanan_id THEN
    CALL cek_order_belum_diinvoice(OLD.pesanan_id);
    IF NEW.pesanan_id <> OLD.pesanan_id THEN
      CALL cek_order_belum_diinvoice(NEW.pesanan_id);
    END IF;
  END IF;
  IF NOT (NEW.jumlah <=> OLD.jumlah) THEN
    CALL catat_perubahan('ukuran_pesanan', OLD.pesanan_id, CONCAT('ukuran_', OLD.ukuran), OLD.jumlah, NEW.jumlah);
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `ukuran_sebelum_delete` BEFORE DELETE ON `ukuran_pesanan` FOR EACH ROW BEGIN
  CALL cek_order_belum_diinvoice(OLD.pesanan_id);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_antrian_produksi` AS SELECT 
 1 AS `work_order_id`,
 1 AS `pesanan_id`,
 1 AS `kode_order`,
 1 AS `customer`,
 1 AS `produk`,
 1 AS `jumlah`,
 1 AS `deadline`,
 1 AS `bahan`,
 1 AS `tahap_saat_ini`,
 1 AS `catatan_produksi`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_arus_kas_bulanan` AS SELECT 
 1 AS `bulan`,
 1 AS `uang_masuk`,
 1 AS `uang_keluar`,
 1 AS `arus_kas`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_invoice` AS SELECT 
 1 AS `nomor_invoice`,
 1 AS `kode_order`,
 1 AS `tanggal_invoice`,
 1 AS `customer`,
 1 AS `instansi`,
 1 AS `produk`,
 1 AS `jumlah`,
 1 AS `harga_satuan`,
 1 AS `total`,
 1 AS `dp`,
 1 AS `total_dibayar`,
 1 AS `balance_due`,
 1 AS `status_pembayaran`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_laporan_pemasukan` AS SELECT 
 1 AS `tanggal_transaksi`,
 1 AS `pesanan_id`,
 1 AS `kode_order`,
 1 AS `nomor_invoice`,
 1 AS `customer`,
 1 AS `instansi`,
 1 AS `jenis_produk`,
 1 AS `jumlah`,
 1 AS `total_pembayaran`,
 1 AS `total_dp`,
 1 AS `total_pelunasan`,
 1 AS `status_pembayaran`,
 1 AS `status_produksi`,
 1 AS `tanggal_selesai`,
 1 AS `keterangan`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_notifikasi` AS SELECT 
 1 AS `jenis`,
 1 AS `untuk_peran`,
 1 AS `pesan`,
 1 AS `pesanan_id`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_order` AS SELECT 
 1 AS `no`,
 1 AS `kode_order`,
 1 AS `jenis_order`,
 1 AS `customer`,
 1 AS `no_whatsapp`,
 1 AS `instansi`,
 1 AS `sumber`,
 1 AS `keterangan`,
 1 AS `jumlah`,
 1 AS `xs`,
 1 AS `s`,
 1 AS `m`,
 1 AS `l`,
 1 AS `xl`,
 1 AS `2xl`,
 1 AS `3xl`,
 1 AS `4xl`,
 1 AS `5xl`,
 1 AS `6xl`,
 1 AS `tanpa_ukuran`,
 1 AS `lengan_panjang`,
 1 AS `lengan_pendek`,
 1 AS `harga_satuan`,
 1 AS `total_pembayaran`,
 1 AS `dp`,
 1 AS `pelunasan`,
 1 AS `total_dibayar`,
 1 AS `kekurangan`,
 1 AS `status_pembayaran`,
 1 AS `status_pengerjaan`,
 1 AS `tahap_saat_ini`,
 1 AS `urutan_tahap`,
 1 AS `lanyard`,
 1 AS `id_card`,
 1 AS `bahan`,
 1 AS `sablon`,
 1 AS `bordir`,
 1 AS `deadline`,
 1 AS `status_order`,
 1 AS `dibuat_dari`,
 1 AS `dibuat_pada`,
 1 AS `pelanggan_id`,
 1 AS `nomor_invoice`,
 1 AS `tanggal_selesai`,
 1 AS `kode_tracking`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_pembayaran_order` AS SELECT 
 1 AS `pesanan_id`,
 1 AS `jumlah`,
 1 AS `harga_satuan`,
 1 AS `total_pembayaran`,
 1 AS `dp`,
 1 AS `pelunasan`,
 1 AS `total_dibayar`,
 1 AS `kekurangan`,
 1 AS `status_pembayaran`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_pembelian` AS SELECT 
 1 AS `id`,
 1 AS `tanggal`,
 1 AS `supplier`,
 1 AS `pesanan_id`,
 1 AS `status`,
 1 AS `total_pembelian`,
 1 AS `tanggal_diterima`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_pengeluaran` AS SELECT 
 1 AS `tanggal`,
 1 AS `jenis_transaksi`,
 1 AS `jumlah`,
 1 AS `keterangan`,
 1 AS `referensi`,
 1 AS `kode_order`,
 1 AS `nomor_invoice`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_stok_bahan` AS SELECT 
 1 AS `id`,
 1 AS `nama`,
 1 AS `jenis_bahan`,
 1 AS `warna`,
 1 AS `satuan`,
 1 AS `stok_tersedia`,
 1 AS `stok_minimum`,
 1 AS `menipis`,
 1 AS `supplier`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_tracking` AS SELECT 
 1 AS `kode_tracking`,
 1 AS `kode_order`,
 1 AS `customer`,
 1 AS `instansi`,
 1 AS `jenis_produk`,
 1 AS `jumlah`,
 1 AS `model_cuttingan`,
 1 AS `bahan`,
 1 AS `warna`,
 1 AS `lengan`,
 1 AS `lanyard`,
 1 AS `id_card`,
 1 AS `sablon`,
 1 AS `bordir`,
 1 AS `model_saku`,
 1 AS `tambahan`,
 1 AS `variasi_lain`,
 1 AS `deadline`,
 1 AS `status_pembayaran`,
 1 AS `tahap_saat_ini`,
 1 AS `progres_persen`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_tracking_riwayat` AS SELECT 
 1 AS `kode_tracking`,
 1 AS `tahap_baru`,
 1 AS `waktu`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_tracking_ukuran` AS SELECT 
 1 AS `kode_tracking`,
 1 AS `ukuran`,
 1 AS `jumlah`*/;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_work_order` AS SELECT 
 1 AS `nomor_wo`,
 1 AS `tanggal_wo`,
 1 AS `status_wo`,
 1 AS `kode_order`,
 1 AS `customer`,
 1 AS `instansi`,
 1 AS `jenis_produk`,
 1 AS `jumlah`,
 1 AS `rincian_ukuran`,
 1 AS `model_cuttingan`,
 1 AS `bahan`,
 1 AS `warna`,
 1 AS `status_desain`,
 1 AS `catatan_desain`,
 1 AS `file_desain`,
 1 AS `lengan`,
 1 AS `lanyard`,
 1 AS `id_card`,
 1 AS `sablon`,
 1 AS `bordir`,
 1 AS `ket_bordir_sablon`,
 1 AS `model_saku`,
 1 AS `tambahan`,
 1 AS `variasi_lain`,
 1 AS `deadline`,
 1 AS `catatan_produksi`,
 1 AS `tahap_saat_ini`*/;
SET character_set_client = @saved_cs_client;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `work_order` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `pesanan_id` bigint NOT NULL,
  `nomor_wo` varchar(40) GENERATED ALWAYS AS (concat(_utf8mb4'WO-',`pesanan_id`)) STORED,
  `tanggal_wo` date NOT NULL DEFAULT (curdate()),
  `desainer` varchar(100) DEFAULT NULL,
  `berkas_wo` varchar(255) DEFAULT NULL,
  `catatan_produksi` text,
  `status_wo` enum('DIBUAT','DITERUSKAN') NOT NULL DEFAULT 'DIBUAT',
  `dibuat_oleh` bigint DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diubah_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pesanan_id` (`pesanan_id`),
  KEY `dibuat_oleh` (`dibuat_oleh`),
  CONSTRAINT `work_order_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  CONSTRAINT `work_order_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `wo_sebelum_insert` BEFORE INSERT ON `work_order` FOR EACH ROW BEGIN
  IF NOT EXISTS (SELECT 1 FROM invoice WHERE pesanan_id = NEW.pesanan_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Work Order hanya bisa dibuat setelah invoice dibuat';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pembayaran WHERE pesanan_id = NEW.pesanan_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Work Order hanya bisa dibuat setelah DP tercatat';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `normalisasi_hp`(`p` VARCHAR(40)) RETURNS varchar(40) CHARSET utf8mb4
    DETERMINISTIC
BEGIN
  DECLARE d VARCHAR(40);
  SET d = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(p, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '');
  IF d LIKE '0%' THEN
    RETURN CONCAT('62', SUBSTRING(d, 2));
  ELSEIF d LIKE '8%' THEN
    RETURN CONCAT('62', d);
  END IF;
  RETURN d;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `catat_perubahan`(IN `p_tabel` VARCHAR(50), IN `p_id` BIGINT, IN `p_kolom` VARCHAR(50), IN `p_lama` TEXT, IN `p_baru` TEXT)
BEGIN
  INSERT INTO riwayat_perubahan(nama_tabel, id_data, kolom, nilai_lama, nilai_baru, diubah_oleh)
  VALUES (p_tabel, p_id, p_kolom, p_lama, p_baru, @id_pengguna);
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `cek_order_belum_diinvoice`(IN `p_pesanan` BIGINT)
BEGIN
  IF EXISTS (SELECT 1 FROM invoice WHERE pesanan_id = p_pesanan) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Harga dan rincian ukuran dikunci setelah invoice dibuat. Batalkan invoice lebih dulu bila perlu koreksi';
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `cek_pembelian_terbuka`(IN `p_pembelian` BIGINT)
BEGIN
  IF (SELECT status FROM pembelian WHERE id = p_pembelian) <> 'DIAJUKAN' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item pembelian hanya bisa diubah saat status DIAJUKAN';
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `ubah_tahap_produksi`(IN `p_pesanan` BIGINT, IN `p_tahap` VARCHAR(40), IN `p_catatan` TEXT, IN `p_user` BIGINT)
BEGIN
  DECLARE v_user_lama BIGINT;
  DECLARE v_catatan_lama TEXT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    SET @id_pengguna = v_user_lama;
    SET @catatan = v_catatan_lama;
    RESIGNAL;
  END;
  SET v_user_lama = @id_pengguna;
  SET v_catatan_lama = @catatan;
  SET @id_pengguna = p_user;
  SET @catatan = p_catatan;
  UPDATE pesanan SET tahap_saat_ini = p_tahap WHERE id = p_pesanan;
  SET @id_pengguna = v_user_lama;
  SET @catatan = v_catatan_lama;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50001 DROP VIEW IF EXISTS `v_antrian_produksi`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_antrian_produksi` AS select `w`.`id` AS `work_order_id`,`o`.`no` AS `pesanan_id`,`o`.`kode_order` AS `kode_order`,`o`.`customer` AS `customer`,`o`.`jenis_order` AS `produk`,`o`.`jumlah` AS `jumlah`,`o`.`deadline` AS `deadline`,`o`.`bahan` AS `bahan`,`o`.`tahap_saat_ini` AS `tahap_saat_ini`,`w`.`catatan_produksi` AS `catatan_produksi` from (`work_order` `w` join `v_order` `o` on((`o`.`no` = `w`.`pesanan_id`))) where ((`w`.`status_wo` = 'DITERUSKAN') and (`o`.`tahap_saat_ini` <> 'Selesai')) order by (`o`.`deadline` is null),`o`.`deadline` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_arus_kas_bulanan`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_arus_kas_bulanan` AS select `x`.`bulan` AS `bulan`,sum(`x`.`masuk`) AS `uang_masuk`,sum(`x`.`keluar`) AS `uang_keluar`,(sum(`x`.`masuk`) - sum(`x`.`keluar`)) AS `arus_kas` from (select date_format(`pembayaran`.`tanggal_bayar`,'%Y-%m') AS `bulan`,`pembayaran`.`jumlah` AS `masuk`,0 AS `keluar` from `pembayaran` union all select date_format(`v_pengeluaran`.`tanggal`,'%Y-%m') AS `DATE_FORMAT(tanggal, '%Y-%m')`,0 AS `0`,`v_pengeluaran`.`jumlah` AS `jumlah` from `v_pengeluaran`) `x` group by `x`.`bulan` order by `x`.`bulan` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_invoice`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_invoice` AS select `i`.`nomor_invoice` AS `nomor_invoice`,`o`.`kode_order` AS `kode_order`,`i`.`tanggal_invoice` AS `tanggal_invoice`,`o`.`customer` AS `customer`,`o`.`instansi` AS `instansi`,`i`.`deskripsi_produk` AS `produk`,`o`.`jumlah` AS `jumlah`,`o`.`harga_satuan` AS `harga_satuan`,`o`.`total_pembayaran` AS `total`,`o`.`dp` AS `dp`,`o`.`total_dibayar` AS `total_dibayar`,`o`.`kekurangan` AS `balance_due`,`o`.`status_pembayaran` AS `status_pembayaran` from (`invoice` `i` join `v_order` `o` on((`o`.`no` = `i`.`pesanan_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_laporan_pemasukan`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_laporan_pemasukan` AS select greatest(`b`.`terakhir`,cast(`o`.`tanggal_selesai` as date)) AS `tanggal_transaksi`,`o`.`no` AS `pesanan_id`,`o`.`kode_order` AS `kode_order`,`o`.`nomor_invoice` AS `nomor_invoice`,`o`.`customer` AS `customer`,`o`.`instansi` AS `instansi`,`o`.`jenis_order` AS `jenis_produk`,`o`.`jumlah` AS `jumlah`,`o`.`total_pembayaran` AS `total_pembayaran`,`o`.`dp` AS `total_dp`,`o`.`pelunasan` AS `total_pelunasan`,`o`.`status_pembayaran` AS `status_pembayaran`,`o`.`tahap_saat_ini` AS `status_produksi`,`o`.`tanggal_selesai` AS `tanggal_selesai`,concat('Pemasukan pesanan lunas dan selesai: ',`o`.`jenis_order`,' x',`o`.`jumlah`) AS `keterangan` from (`v_order` `o` join (select `pembayaran`.`pesanan_id` AS `pesanan_id`,max(`pembayaran`.`tanggal_bayar`) AS `terakhir` from `pembayaran` group by `pembayaran`.`pesanan_id`) `b` on((`b`.`pesanan_id` = `o`.`no`))) where ((`o`.`status_order` <> 'BATAL') and (`o`.`status_pembayaran` = 'LUNAS') and (`o`.`tahap_saat_ini` = 'Selesai')) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_notifikasi`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_notifikasi` AS select 'ORDER_BARU' AS `jenis`,'CS' AS `untuk_peran`,concat('Form Order baru dari ',`o`.`customer`,' (',`o`.`kode_order`,')') AS `pesan`,`o`.`no` AS `pesanan_id` from `v_order` `o` where (`o`.`status_order` = 'BARU') union all select 'PERLU_DILENGKAPI' AS `PERLU_DILENGKAPI`,'CS' AS `CS`,concat('Order ',`o`.`kode_order`,' belum lengkap (harga/deadline)') AS `Name_exp_7`,`o`.`no` AS `no` from `v_order` `o` where ((`o`.`status_order` in ('BARU','DIKONFIRMASI')) and ((`o`.`harga_satuan` is null) or (`o`.`deadline` is null))) union all select 'DEADLINE_DEKAT' AS `DEADLINE_DEKAT`,'CS,PRODUKSI,OWNER' AS `CS,PRODUKSI,OWNER`,concat('Order ',`o`.`kode_order`,' deadline ',`o`.`deadline`) AS `CONCAT('Order ', o.kode_order, ' deadline ', o.deadline)`,`o`.`no` AS `no` from `v_order` `o` where ((`o`.`status_order` <> 'BATAL') and (`o`.`tahap_saat_ini` <> 'Selesai') and (`o`.`deadline` <= (curdate() + interval 3 day))) union all select 'PEMBAYARAN' AS `PEMBAYARAN`,'CS' AS `CS`,concat('Order ',`o`.`kode_order`,' sudah ',`o`.`tahap_saat_ini`,' tetapi belum lunas') AS `Name_exp_15`,`o`.`no` AS `no` from `v_order` `o` where ((`o`.`status_order` = 'DIKONFIRMASI') and (`o`.`status_pembayaran` <> 'LUNAS') and (`o`.`tahap_saat_ini` in ('Packing','Selesai'))) union all select 'REVISI_QC' AS `REVISI_QC`,'PRODUKSI' AS `PRODUKSI`,concat('Order ',`o`.`kode_order`,' perlu revisi sesuai catatan QC') AS `Name_exp_19`,`o`.`no` AS `no` from ((`qc` `q` join `work_order` `w` on((`w`.`id` = `q`.`work_order_id`))) join `v_order` `o` on((`o`.`no` = `w`.`pesanan_id`))) where ((`q`.`hasil` = 'REVISI') and (`q`.`id` = (select max(`q2`.`id`) from `qc` `q2` where (`q2`.`work_order_id` = `q`.`work_order_id`))) and (`o`.`urutan_tahap` < (select `tahap_produksi`.`urutan` from `tahap_produksi` where (`tahap_produksi`.`nama` = 'QC')))) union all select 'ORDER_SELESAI' AS `ORDER_SELESAI`,'CS,OWNER' AS `CS,OWNER`,concat('Order ',`o`.`kode_order`,' sudah selesai') AS `CONCAT('Order ', o.kode_order, ' sudah selesai')`,`o`.`no` AS `no` from `v_order` `o` where ((`o`.`tahap_saat_ini` = 'Selesai') and exists(select 1 from `riwayat_tahap` `r` where ((`r`.`pesanan_id` = `o`.`no`) and (`r`.`tahap_baru` = 'Selesai') and (`r`.`waktu` >= (now() - interval 7 day))))) union all select 'STOK_MENIPIS' AS `STOK_MENIPIS`,'PRODUKSI,OWNER' AS `PRODUKSI,OWNER`,concat('Stok ',`v`.`nama`,' ',`v`.`warna`,' tinggal ',`v`.`stok_tersedia`,' ',`v`.`satuan`) AS `Name_exp_27`,`v`.`id` AS `id` from `v_stok_bahan` `v` where (`v`.`menipis` = 1) union all select 'PEMBELIAN_MENUNGGU' AS `PEMBELIAN_MENUNGGU`,'OWNER' AS `OWNER`,concat('Pengajuan pembelian #',`p`.`id`,' menunggu persetujuan') AS `CONCAT('Pengajuan pembelian #', p.id, ' menunggu persetujuan')`,`p`.`id` AS `id` from `pembelian` `p` where (`p`.`status` = 'DIAJUKAN') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_order`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_order` AS select `p`.`id` AS `no`,concat(`p`.`id`,'_',`p`.`hp_4_digit`) AS `kode_order`,`p`.`jenis_produk` AS `jenis_order`,`c`.`nama` AS `customer`,`c`.`no_whatsapp` AS `no_whatsapp`,coalesce(`p`.`instansi`,`c`.`instansi`) AS `instansi`,`c`.`sumber_informasi` AS `sumber`,`p`.`keterangan` AS `keterangan`,`k`.`jumlah` AS `jumlah`,`uk`.`xs` AS `xs`,`uk`.`s` AS `s`,`uk`.`m` AS `m`,`uk`.`l` AS `l`,`uk`.`xl` AS `xl`,`uk`.`2xl` AS `2xl`,`uk`.`3xl` AS `3xl`,`uk`.`4xl` AS `4xl`,`uk`.`5xl` AS `5xl`,`uk`.`6xl` AS `6xl`,`uk`.`tanpa_ukuran` AS `tanpa_ukuran`,(`s`.`lengan` = 'PANJANG') AS `lengan_panjang`,(`s`.`lengan` = 'PENDEK') AS `lengan_pendek`,`p`.`harga_satuan` AS `harga_satuan`,`k`.`total_pembayaran` AS `total_pembayaran`,`k`.`dp` AS `dp`,`k`.`pelunasan` AS `pelunasan`,`k`.`total_dibayar` AS `total_dibayar`,`k`.`kekurangan` AS `kekurangan`,`k`.`status_pembayaran` AS `status_pembayaran`,`p`.`tahap_saat_ini` AS `status_pengerjaan`,`p`.`tahap_saat_ini` AS `tahap_saat_ini`,`tp`.`urutan` AS `urutan_tahap`,if((`s`.`pakai_lanyard` = 1),'Ya','Tidak') AS `lanyard`,if((`s`.`pakai_id_card` = 1),'Ya','Tidak') AS `id_card`,`s`.`bahan` AS `bahan`,if((`s`.`pakai_sablon` = 1),'Ya','Tidak') AS `sablon`,if((`s`.`pakai_bordir` = 1),'Ya','Tidak') AS `bordir`,`p`.`deadline` AS `deadline`,`p`.`status_order` AS `status_order`,`p`.`dibuat_dari` AS `dibuat_dari`,`p`.`dibuat_pada` AS `dibuat_pada`,`p`.`pelanggan_id` AS `pelanggan_id`,`i`.`nomor_invoice` AS `nomor_invoice`,`p`.`selesai_pada` AS `tanggal_selesai`,`p`.`kode_tracking` AS `kode_tracking` from ((((((`pesanan` `p` join `pelanggan` `c` on((`c`.`id` = `p`.`pelanggan_id`))) join `v_pembayaran_order` `k` on((`k`.`pesanan_id` = `p`.`id`))) join `tahap_produksi` `tp` on((`tp`.`nama` = `p`.`tahap_saat_ini`))) left join `spesifikasi_pesanan` `s` on((`s`.`pesanan_id` = `p`.`id`))) left join `invoice` `i` on((`i`.`pesanan_id` = `p`.`id`))) left join (select `ukuran_pesanan`.`pesanan_id` AS `pesanan_id`,sum((case when (`ukuran_pesanan`.`ukuran` = 'XS') then `ukuran_pesanan`.`jumlah` end)) AS `xs`,sum((case when (`ukuran_pesanan`.`ukuran` = 'S') then `ukuran_pesanan`.`jumlah` end)) AS `s`,sum((case when (`ukuran_pesanan`.`ukuran` = 'M') then `ukuran_pesanan`.`jumlah` end)) AS `m`,sum((case when (`ukuran_pesanan`.`ukuran` = 'L') then `ukuran_pesanan`.`jumlah` end)) AS `l`,sum((case when (`ukuran_pesanan`.`ukuran` = 'XL') then `ukuran_pesanan`.`jumlah` end)) AS `xl`,sum((case when (`ukuran_pesanan`.`ukuran` = '2XL') then `ukuran_pesanan`.`jumlah` end)) AS `2xl`,sum((case when (`ukuran_pesanan`.`ukuran` = '3XL') then `ukuran_pesanan`.`jumlah` end)) AS `3xl`,sum((case when (`ukuran_pesanan`.`ukuran` = '4XL') then `ukuran_pesanan`.`jumlah` end)) AS `4xl`,sum((case when (`ukuran_pesanan`.`ukuran` = '5XL') then `ukuran_pesanan`.`jumlah` end)) AS `5xl`,sum((case when (`ukuran_pesanan`.`ukuran` = '6XL') then `ukuran_pesanan`.`jumlah` end)) AS `6xl`,sum((case when (`ukuran_pesanan`.`ukuran` = 'TANPA_UKURAN') then `ukuran_pesanan`.`jumlah` end)) AS `tanpa_ukuran` from `ukuran_pesanan` group by `ukuran_pesanan`.`pesanan_id`) `uk` on((`uk`.`pesanan_id` = `p`.`id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_pembayaran_order`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_pembayaran_order` AS select `x`.`pesanan_id` AS `pesanan_id`,`x`.`jumlah` AS `jumlah`,`x`.`harga_satuan` AS `harga_satuan`,`x`.`total_pembayaran` AS `total_pembayaran`,`x`.`dp` AS `dp`,`x`.`pelunasan` AS `pelunasan`,`x`.`total_dibayar` AS `total_dibayar`,(`x`.`total_pembayaran` - `x`.`total_dibayar`) AS `kekurangan`,(case when (`x`.`total_dibayar` <= 0) then 'BELUM DIBAYAR' when ((`x`.`total_pembayaran` > 0) and (`x`.`total_dibayar` >= `x`.`total_pembayaran`)) then 'LUNAS' else 'DP' end) AS `status_pembayaran` from (select `p`.`id` AS `pesanan_id`,coalesce(`u`.`jumlah`,0) AS `jumlah`,`p`.`harga_satuan` AS `harga_satuan`,(coalesce(`u`.`jumlah`,0) * coalesce(`p`.`harga_satuan`,0)) AS `total_pembayaran`,coalesce(`b`.`dp`,0) AS `dp`,coalesce(`b`.`pelunasan`,0) AS `pelunasan`,coalesce(`b`.`dibayar`,0) AS `total_dibayar` from ((`pesanan` `p` left join (select `ukuran_pesanan`.`pesanan_id` AS `pesanan_id`,sum(`ukuran_pesanan`.`jumlah`) AS `jumlah` from `ukuran_pesanan` group by `ukuran_pesanan`.`pesanan_id`) `u` on((`u`.`pesanan_id` = `p`.`id`))) left join (select `pembayaran`.`pesanan_id` AS `pesanan_id`,sum(`pembayaran`.`jumlah`) AS `dibayar`,sum((case when (`pembayaran`.`jenis` = 'DP') then `pembayaran`.`jumlah` else 0 end)) AS `dp`,sum((case when (`pembayaran`.`jenis` = 'PELUNASAN') then `pembayaran`.`jumlah` else 0 end)) AS `pelunasan` from `pembayaran` group by `pembayaran`.`pesanan_id`) `b` on((`b`.`pesanan_id` = `p`.`id`)))) `x` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_pembelian`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_pembelian` AS select `p`.`id` AS `id`,`p`.`tanggal` AS `tanggal`,`sp`.`nama` AS `supplier`,`p`.`pesanan_id` AS `pesanan_id`,`p`.`status` AS `status`,round(coalesce(`i`.`total`,0),2) AS `total_pembelian`,`p`.`tanggal_diterima` AS `tanggal_diterima` from ((`pembelian` `p` left join `supplier` `sp` on((`sp`.`id` = `p`.`supplier_id`))) left join (select `pembelian_item`.`pembelian_id` AS `pembelian_id`,sum((coalesce(`pembelian_item`.`jumlah_diterima`,`pembelian_item`.`jumlah`) * `pembelian_item`.`harga_satuan`)) AS `total` from `pembelian_item` group by `pembelian_item`.`pembelian_id`) `i` on((`i`.`pembelian_id` = `p`.`id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_pengeluaran`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_pengeluaran` AS select `x`.`tanggal` AS `tanggal`,`x`.`jenis_transaksi` AS `jenis_transaksi`,`x`.`jumlah` AS `jumlah`,`x`.`keterangan` AS `keterangan`,`x`.`referensi` AS `referensi`,(case when (`p`.`id` is null) then NULL else concat(`p`.`id`,'_',`p`.`hp_4_digit`) end) AS `kode_order`,`i`.`nomor_invoice` AS `nomor_invoice` from (((select `v`.`tanggal_diterima` AS `tanggal`,'PEMBELIAN_BAHAN' AS `jenis_transaksi`,`v`.`total_pembelian` AS `jumlah`,concat('Pembelian bahan',coalesce(concat(' - ',`v`.`supplier`),'')) AS `keterangan`,concat('Pembelian #',`v`.`id`) AS `referensi`,`v`.`pesanan_id` AS `pesanan_id` from `v_pembelian` `v` where (`v`.`status` = 'DITERIMA') union all select `pl`.`tanggal` AS `tanggal`,cast(`pl`.`kategori` as char charset utf8mb4) AS `CAST(pl.kategori AS CHAR)`,`pl`.`jumlah` AS `jumlah`,coalesce(`pl`.`keterangan`,'Pengeluaran') AS `COALESCE(pl.keterangan, 'Pengeluaran')`,concat('Pengeluaran #',`pl`.`id`) AS `CONCAT('Pengeluaran #', pl.id)`,`pl`.`pesanan_id` AS `pesanan_id` from `pengeluaran_lain` `pl`) `x` left join `pesanan` `p` on((`p`.`id` = `x`.`pesanan_id`))) left join `invoice` `i` on((`i`.`pesanan_id` = `x`.`pesanan_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_stok_bahan`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_stok_bahan` AS select `b`.`id` AS `id`,`b`.`nama` AS `nama`,`b`.`jenis_bahan` AS `jenis_bahan`,`b`.`warna` AS `warna`,`b`.`satuan` AS `satuan`,coalesce(`t`.`stok`,0) AS `stok_tersedia`,`b`.`stok_minimum` AS `stok_minimum`,(coalesce(`t`.`stok`,0) <= `b`.`stok_minimum`) AS `menipis`,`sp`.`nama` AS `supplier` from ((`bahan_baku` `b` left join (select `transaksi_bahan`.`bahan_id` AS `bahan_id`,sum(`transaksi_bahan`.`jumlah`) AS `stok` from `transaksi_bahan` group by `transaksi_bahan`.`bahan_id`) `t` on((`t`.`bahan_id` = `b`.`id`))) left join `supplier` `sp` on((`sp`.`id` = `b`.`supplier_id`))) where (`b`.`aktif` = 1) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_tracking`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_tracking` AS select `o`.`kode_tracking` AS `kode_tracking`,`o`.`kode_order` AS `kode_order`,`o`.`customer` AS `customer`,`o`.`instansi` AS `instansi`,`o`.`jenis_order` AS `jenis_produk`,`o`.`jumlah` AS `jumlah`,`s`.`model_cuttingan` AS `model_cuttingan`,`s`.`bahan` AS `bahan`,`s`.`warna` AS `warna`,`s`.`lengan` AS `lengan`,`o`.`lanyard` AS `lanyard`,`o`.`id_card` AS `id_card`,`o`.`sablon` AS `sablon`,`o`.`bordir` AS `bordir`,`s`.`model_saku` AS `model_saku`,`s`.`tambahan` AS `tambahan`,`s`.`variasi_lain` AS `variasi_lain`,`o`.`deadline` AS `deadline`,`o`.`status_pembayaran` AS `status_pembayaran`,`o`.`tahap_saat_ini` AS `tahap_saat_ini`,round(((100 * (`o`.`urutan_tahap` - 1)) / (select (max(`tahap_produksi`.`urutan`) - min(`tahap_produksi`.`urutan`)) from `tahap_produksi`)),0) AS `progres_persen` from (`v_order` `o` left join `spesifikasi_pesanan` `s` on((`s`.`pesanan_id` = `o`.`no`))) where (`o`.`status_order` <> 'BATAL') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_tracking_riwayat`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_tracking_riwayat` AS select `p`.`kode_tracking` AS `kode_tracking`,'Order Diterima' AS `tahap_baru`,`p`.`dibuat_pada` AS `waktu` from `pesanan` `p` where (`p`.`status_order` <> 'BATAL') union all select `p`.`kode_tracking` AS `kode_tracking`,`r`.`tahap_baru` AS `tahap_baru`,`r`.`waktu` AS `waktu` from (`riwayat_tahap` `r` join `pesanan` `p` on((`p`.`id` = `r`.`pesanan_id`))) where (`p`.`status_order` <> 'BATAL') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_tracking_ukuran`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_tracking_ukuran` AS select `p`.`kode_tracking` AS `kode_tracking`,`u`.`ukuran` AS `ukuran`,`u`.`jumlah` AS `jumlah` from (`ukuran_pesanan` `u` join `pesanan` `p` on((`p`.`id` = `u`.`pesanan_id`))) where (`p`.`status_order` <> 'BATAL') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_work_order`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_work_order` AS select `w`.`nomor_wo` AS `nomor_wo`,`w`.`tanggal_wo` AS `tanggal_wo`,`w`.`status_wo` AS `status_wo`,`o`.`kode_order` AS `kode_order`,`o`.`customer` AS `customer`,`o`.`instansi` AS `instansi`,`o`.`jenis_order` AS `jenis_produk`,`o`.`jumlah` AS `jumlah`,(select group_concat(concat(`u`.`ukuran`,': ',`u`.`jumlah`) order by `u`.`ukuran` ASC separator ', ') from `ukuran_pesanan` `u` where (`u`.`pesanan_id` = `o`.`no`)) AS `rincian_ukuran`,`s`.`model_cuttingan` AS `model_cuttingan`,`s`.`bahan` AS `bahan`,`s`.`warna` AS `warna`,`s`.`status_desain` AS `status_desain`,`s`.`catatan_desain` AS `catatan_desain`,(select group_concat(`f`.`lokasi_file` separator ', ') from `file_desain` `f` where (`f`.`pesanan_id` = `o`.`no`)) AS `file_desain`,`s`.`lengan` AS `lengan`,`o`.`lanyard` AS `lanyard`,`o`.`id_card` AS `id_card`,`o`.`sablon` AS `sablon`,`o`.`bordir` AS `bordir`,`s`.`ket_bordir_sablon` AS `ket_bordir_sablon`,`s`.`model_saku` AS `model_saku`,`s`.`tambahan` AS `tambahan`,`s`.`variasi_lain` AS `variasi_lain`,`o`.`deadline` AS `deadline`,`w`.`catatan_produksi` AS `catatan_produksi`,`o`.`tahap_saat_ini` AS `tahap_saat_ini` from ((`work_order` `w` join `v_order` `o` on((`o`.`no` = `w`.`pesanan_id`))) left join `spesifikasi_pesanan` `s` on((`s`.`pesanan_id` = `w`.`pesanan_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

