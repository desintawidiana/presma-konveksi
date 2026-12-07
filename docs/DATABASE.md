# Inventaris Database Presma Konveksi

Dibuat dari audit kode dan skema. "Dipakai oleh" memuat kelas backend yang menyebut tabel atau view tersebut secara langsung, dan view yang mengambil datanya dari tabel itu. Tabel yang diisi trigger dapat tidak muncul di kolom kelas.

## Tabel (25)

| Tabel | Fungsi | Dipakai oleh |
|---|---|---|
| `pengguna` | Akun login dan peran (OWNER, CS, PRODUKSI); nomor telepon dan target bulanan. | InventarisController, InvoiceController, InvoicePembayaranController, KaryawanController, OwnerController, OwnerLaporanController, OwnerOrderController, PembayaranController, Pengguna, PesananController, ProduksiController, StokController, TrackingBoardController, WorkOrderController |
| `pelanggan` | Data pelanggan (nama, WhatsApp, instansi, sumber informasi). | Pelanggan, PelangganController, PesananController, PesananService; lewat view: `v_order` |
| `pesanan` | Order utama: jenis, jumlah, harga, deadline, status, dan CS pemegang order (ditangani_oleh). | InvoiceController, NotifikasiController, OwnerLaporanController, OwnerOrderController, Pesanan, PesananController, TrackingBoardController, WorkOrderController; lewat view: `v_order`, `v_pembayaran_order`, `v_pengeluaran`, `v_tracking_riwayat`, `v_tracking_ukuran` |
| `spesifikasi_pesanan` | Spesifikasi desain/produk tiap pesanan (satu-satu dengan pesanan). | SpesifikasiPesanan; lewat view: `v_order`, `v_tracking`, `v_work_order` |
| `ukuran_pesanan` | Rincian ukuran dan jumlah per pesanan. | InvoiceController, InvoicePembayaranController, UkuranPesanan; lewat view: `v_order`, `v_pembayaran_order`, `v_tracking_ukuran`, `v_work_order` |
| `invoice` | Tagihan yang diterbitkan untuk pesanan. | Invoice, InvoiceController, InvoicePembayaranController, OwnerLaporanController, PembayaranController, PesananController, WorkOrderController; lewat view: `v_invoice`, `v_order`, `v_pengeluaran` |
| `pembayaran` | Catatan uang masuk (DP, pelunasan) per invoice. | InvoicePembayaranController, NotifikasiController, OwnerController, OwnerLaporanController, Pembayaran, PembayaranController, PesananController; lewat view: `v_arus_kas_bulanan`, `v_laporan_pemasukan`, `v_pembayaran_order` |
| `work_order` | Perintah kerja produksi yang diteruskan CS ke tim Produksi. | OwnerController, OwnerLaporanController, PesananController, StokController, TrackingBoardController, WorkOrder, WorkOrderController; lewat view: `v_antrian_produksi`, `v_notifikasi`, `v_work_order` |
| `tahap_produksi` | Master 8 tahap produksi beserta urutannya. | ProduksiController, TrackingBoardController, TrackingController; lewat view: `v_notifikasi`, `v_order`, `v_tracking` |
| `riwayat_tahap` | Riwayat perpindahan tahap produksi, catatan, dan penanggung jawab. | OwnerController, OwnerLaporanController, PesananController, ProduksiController, TrackingBoardController; lewat view: `v_notifikasi`, `v_tracking_riwayat` |
| `qc` | Hasil pemeriksaan QC (lulus atau revisi). | OwnerController, Qc; lewat view: `v_notifikasi` |
| `bahan_baku` | Master bahan: nama, jenis, warna, satuan, stok minimum, lokasi, prioritas. | InventarisController, OwnerController, OwnerLaporanController, PembelianController, StokController; lewat view: `v_stok_bahan` |
| `supplier` | Master pemasok bahan. | InventarisController, OwnerController, PembelianController; lewat view: `v_pembelian`, `v_pengeluaran`, `v_stok_bahan` |
| `transaksi_bahan` | Buku besar stok (stok = jumlah transaksi); tidak boleh diubah atau dihapus. | InventarisController, OwnerLaporanController, StokController; lewat view: `v_stok_bahan` |
| `stok_opname` | Koreksi stok berdasarkan hitung fisik; trigger membuat transaksi OPNAME. | InventarisController, StokController |
| `pembelian` | Pengajuan pembelian bahan (diajukan, disetujui atau ditolak, diterima). | InventarisController, OwnerController, OwnerLaporanController, PembelianController; lewat view: `v_notifikasi`, `v_pembelian` |
| `pembelian_item` | Rincian bahan, jumlah, dan harga per pembelian. | InventarisController, OwnerController, OwnerLaporanController, PembelianController; lewat view: `v_pembelian` |
| `pengeluaran_lain` | Pengeluaran operasional di luar pembelian bahan, dicatat Owner. | OwnerLaporanController; lewat view: `v_pengeluaran` |
| `riwayat_perubahan` | Jejak audit perubahan data penting, diisi otomatis oleh trigger. | OwnerLaporanController, TrackingBoardController |
| `aset_tetap` | Mesin dan aset operasional (jumlah, lokasi, kondisi). | InventarisController |
| `riwayat_inventaris` | Catatan penambahan, perubahan data, dan penonaktifan inventaris dan aset. | InventarisController |
| `notifikasi` | Riwayat notifikasi: setiap kondisi yang terdeteksi dari `v_notifikasi`, lengkap dengan waktu muncul (`dibuat_pada`) dan waktu selesai (`selesai_pada`). Disimpan 90 hari. | NotifikasiController |
| `notifikasi_dibaca` | Penanda notifikasi yang sudah dibaca, per pengguna dan per catatan notifikasi. | NotifikasiController |

## View (14)

| View | Dipakai oleh |
|---|---|
| `v_antrian_produksi` | OwnerController, ProduksiController |
| `v_arus_kas_bulanan` | OwnerLaporanController |
| `v_invoice` | InvoiceController |
| `v_laporan_pemasukan` | OwnerController, OwnerLaporanController |
| `v_notifikasi` | NotifikasiController |
| `v_order` | InvoiceController, InvoicePembayaranController, OwnerController, OwnerLaporanController, PembayaranController, PembelianController, PesananController, TrackingBoardController, WorkOrderController; lewat view: `v_antrian_produksi`, `v_invoice`, `v_laporan_pemasukan`, `v_notifikasi`, `v_tracking`, `v_work_order` |
| `v_pembayaran_order` | PembayaranController, PesananController; lewat view: `v_order` |
| `v_pembelian` | OwnerLaporanController, PembelianController; lewat view: `v_pengeluaran` |
| `v_pengeluaran` | OwnerController, OwnerLaporanController; lewat view: `v_arus_kas_bulanan` |
| `v_stok_bahan` | InventarisController, OwnerController, PembelianController, StokController; lewat view: `v_notifikasi` |
| `v_tracking` | TrackingController |
| `v_tracking_riwayat` | TrackingController |
| `v_tracking_ukuran` | TrackingController |
| `v_work_order` | WorkOrderController |

## Trigger (26)

Aturan bisnis yang dijaga langsung di database (validasi, penomoran, penghitungan, jejak audit): `invoice_sebelum_delete`, `invoice_sebelum_insert`, `pelanggan_sebelum_insert`, `pelanggan_sebelum_update`, `pembayaran_sebelum_delete`, `pembayaran_sebelum_insert`, `pembayaran_sebelum_update`, `pembelian_sebelum_update`, `pembelian_item_sebelum_delete`, `pembelian_item_sebelum_insert`, `pembelian_item_sebelum_update`, `pesanan_sebelum_insert`, `pesanan_sebelum_update`, `qc_setelah_insert`, `spesifikasi_sebelum_update`, `opname_sebelum_delete`, `opname_sebelum_insert`, `opname_sebelum_update`, `opname_setelah_insert`, `transaksi_sebelum_delete`, `transaksi_sebelum_insert`, `transaksi_sebelum_update`, `ukuran_sebelum_delete`, `ukuran_sebelum_insert`, `ukuran_sebelum_update`, `wo_sebelum_insert`.

## Objek yang dihapus dalam pembersihan (migrasi 004)

| Objek | Alasan |
|---|---|
| `kebutuhan_bahan` (tabel) | Fitur kebutuhan bahan per Work Order tidak pernah dibuat di aplikasi; tabel tidak pernah terisi. |
| `v_kebutuhan_bahan`, `v_kekurangan_bahan` | Hanya turunan dari `kebutuhan_bahan`. |
| `v_ringkasan_keuangan`, `v_laporan_bulanan`, `v_transaksi_keuangan`, `v_transaksi_pembayaran` | Hanya dipakai endpoint generik `/api/laporan/{nama}` yang tidak dipanggil halaman mana pun; halaman Keuangan dan Laporan menghitung lewat `OwnerLaporanController`. |

| `target_bulanan` | Target pemasukan per bulan yang diatur Owner. | OwnerController |
| `bahan_kategori` | Peta bahan ke kategori/tahap penggunaan (Cutting, Jahit, Packing, dst.) untuk filter bahan di Stok dan Pembelian. | PembelianController, StokController |

## Perubahan 006: kategori penggunaan bahan

- `transaksi_bahan.kategori_penggunaan`: kategori saat bahan dipakai (riwayat Stok).
- `pembelian_item.kategori_penggunaan`: kategori saat bahan dibeli (riwayat Pembelian).
- `bahan_kategori`: bahan boleh dipakai di kategori mana saja. Bahan yang belum dipetakan tampil di semua kategori.
- Nilai kategori: PERSIAPAN, CUTTING, JAHIT, BORDIR, SABLON, FINISHING, QC, PACKING, UMUM.
- Berkas: `database/perubahan/006_kategori_penggunaan_bahan.sql`, dijalankan setelah dump dasar.

## Catatan: `file_desain`

Tabel `file_desain` belum dipakai: tidak ada kode yang menulis atau membacanya, dan halaman detail order menyatakan unggah lampiran desain belum tersedia. Tabel ini hanya muncul sebagai kolom di view `v_work_order`; dibersihkan pada tahap berikutnya setelah definisi view dari database aktif diperiksa.
