-- =====================================================================
-- PERUBAHAN DATABASE 001  |  Presma Konveksi
-- Tujuan : menyesuaikan database dengan halaman Invoice, Pembayaran,
--          dan Work Order pada frontend CS.
-- Aman   : hanya MENAMBAH kolom (bernilai bawaan) dan MENGGANTI view.
--          Data lama tidak berubah. Jalankan SEKALI.
-- Cara   : phpMyAdmin / HeidiSQL -> pilih database -> tab SQL -> tempel -> Go.
-- =====================================================================

-- 1) INVOICE: diskon dan biaya tambahan (mis. ongkir) per invoice.
ALTER TABLE `invoice`
  ADD COLUMN `diskon`         DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER `deskripsi_produk`,
  ADD COLUMN `biaya_tambahan` DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER `diskon`,
  ADD CONSTRAINT `invoice_cek_nominal` CHECK (`diskon` >= 0 AND `biaya_tambahan` >= 0);

-- 2) PEMBAYARAN: lokasi file bukti bayar (foto/PDF), boleh kosong.
ALTER TABLE `pembayaran`
  ADD COLUMN `bukti_bayar` VARCHAR(255) NULL AFTER `keterangan`;

-- 3) WORK ORDER: nama desainer dan berkas WO (path file atau tautan).
ALTER TABLE `work_order`
  ADD COLUMN `desainer`  VARCHAR(100) NULL AFTER `tanggal_wo`,
  ADD COLUMN `berkas_wo` VARCHAR(255) NULL AFTER `desainer`;

-- 4) VIEW total tagihan: subtotal - diskon + biaya tambahan.
--    Rumus ini dipakai trigger pembayaran (batas pembayaran) dan semua
--    laporan, sehingga seluruh sistem otomatis konsisten.
CREATE OR REPLACE VIEW `v_pembayaran_order` AS
SELECT x.pesanan_id AS pesanan_id,
       x.jumlah AS jumlah,
       x.harga_satuan AS harga_satuan,
       x.total_pembayaran AS total_pembayaran,
       x.dp AS dp,
       x.pelunasan AS pelunasan,
       x.total_dibayar AS total_dibayar,
       (x.total_pembayaran - x.total_dibayar) AS kekurangan,
       (CASE WHEN x.total_dibayar <= 0 THEN 'BELUM DIBAYAR'
             WHEN x.total_pembayaran > 0 AND x.total_dibayar >= x.total_pembayaran THEN 'LUNAS'
             ELSE 'DP' END) AS status_pembayaran
FROM (
  SELECT p.id AS pesanan_id,
         COALESCE(u.jumlah, 0) AS jumlah,
         p.harga_satuan AS harga_satuan,
         (COALESCE(u.jumlah, 0) * COALESCE(p.harga_satuan, 0)
            - COALESCE(i.diskon, 0) + COALESCE(i.biaya_tambahan, 0)) AS total_pembayaran,
         COALESCE(b.dp, 0) AS dp,
         COALESCE(b.pelunasan, 0) AS pelunasan,
         COALESCE(b.dibayar, 0) AS total_dibayar
  FROM pesanan p
  LEFT JOIN (SELECT pesanan_id, SUM(jumlah) AS jumlah
               FROM ukuran_pesanan GROUP BY pesanan_id) u ON u.pesanan_id = p.id
  LEFT JOIN invoice i ON i.pesanan_id = p.id
  LEFT JOIN (SELECT pesanan_id,
                    SUM(jumlah) AS dibayar,
                    SUM(CASE WHEN jenis = 'DP' THEN jumlah ELSE 0 END) AS dp,
                    SUM(CASE WHEN jenis = 'PELUNASAN' THEN jumlah ELSE 0 END) AS pelunasan
               FROM pembayaran GROUP BY pesanan_id) b ON b.pesanan_id = p.id
) x;

-- 5) VIEW invoice: tampilkan rincian subtotal, diskon, biaya tambahan.
CREATE OR REPLACE VIEW `v_invoice` AS
SELECT i.nomor_invoice AS nomor_invoice,
       o.kode_order AS kode_order,
       i.tanggal_invoice AS tanggal_invoice,
       o.customer AS customer,
       o.instansi AS instansi,
       i.deskripsi_produk AS produk,
       o.jumlah AS jumlah,
       o.harga_satuan AS harga_satuan,
       (o.jumlah * o.harga_satuan) AS subtotal,
       i.diskon AS diskon,
       i.biaya_tambahan AS biaya_tambahan,
       o.total_pembayaran AS total,
       o.dp AS dp,
       o.total_dibayar AS total_dibayar,
       o.kekurangan AS balance_due,
       o.status_pembayaran AS status_pembayaran
FROM invoice i JOIN v_order o ON o.no = i.pesanan_id;

-- 6) TRIGGER invoice: tambah aturan "diskon tidak boleh melebihi subtotal".
--    (aturan lama tetap: order harus DIKONFIRMASI, harga & ukuran lengkap,
--     nomor invoice dan deskripsi dibuat otomatis oleh database.)
DROP TRIGGER IF EXISTS `invoice_sebelum_insert`;
DELIMITER $$
CREATE TRIGGER `invoice_sebelum_insert` BEFORE INSERT ON `invoice` FOR EACH ROW BEGIN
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
END$$
DELIMITER ;
