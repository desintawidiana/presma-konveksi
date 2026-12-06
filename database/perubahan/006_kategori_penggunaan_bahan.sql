-- 006: kategori penggunaan bahan.
--  1) transaksi_bahan.kategori_penggunaan : kategori saat bahan dipakai (riwayat Stok)
--  2) pembelian_item.kategori_penggunaan  : kategori saat bahan dibeli (riwayat Pembelian)
--  3) bahan_kategori                      : bahan boleh dipakai di kategori/tahap mana saja
-- Jalankan SEKALI di atas dump dasar (sudah memuat 001 s/d 005).

ALTER TABLE transaksi_bahan
  ADD COLUMN kategori_penggunaan
    ENUM('PERSIAPAN','CUTTING','JAHIT','BORDIR','SABLON','FINISHING','QC','PACKING','UMUM') NULL
    AFTER keterangan;

ALTER TABLE pembelian_item
  ADD COLUMN kategori_penggunaan
    ENUM('PERSIAPAN','CUTTING','JAHIT','BORDIR','SABLON','FINISHING','QC','PACKING','UMUM') NULL
    AFTER harga_satuan;

CREATE TABLE bahan_kategori (
  bahan_id BIGINT NOT NULL,
  kategori ENUM('PERSIAPAN','CUTTING','JAHIT','BORDIR','SABLON','FINISHING','QC','PACKING','UMUM') NOT NULL,
  PRIMARY KEY (bahan_id, kategori),
  CONSTRAINT fk_bahan_kategori_bahan FOREIGN KEY (bahan_id) REFERENCES bahan_baku (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Isi awal dari nama/jenis bahan (aturan kata kunci yang sebelumnya ada di halaman Pembelian).
-- Bahan yang tidak cocok dengan aturan mana pun tetap tampil di semua kategori di aplikasi.
INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'CUTTING' FROM bahan_baku WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%kain%';

INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'JAHIT' FROM bahan_baku
 WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%benang%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%kain%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%resleting%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%kancing%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%label%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%aksesori%';

INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'BORDIR' FROM bahan_baku
 WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%benang%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%bordir%';

INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'SABLON' FROM bahan_baku
 WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%tinta%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%cat%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%screen%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%rubber%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%plastisol%';

INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'FINISHING' FROM bahan_baku
 WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%label%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%kancing%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%aksesori%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%resleting%';

INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'QC' FROM bahan_baku
 WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%plastik%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%label%';

INSERT IGNORE INTO bahan_kategori (bahan_id, kategori)
SELECT id, 'PACKING' FROM bahan_baku
 WHERE CONCAT_WS(' ', nama, jenis_bahan) LIKE '%plastik%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%kardus%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%lakban%' OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%packing%'
    OR CONCAT_WS(' ', nama, jenis_bahan) LIKE '%box%';
