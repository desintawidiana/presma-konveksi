# Penjelasan Backend Presma Konveksi (untuk bimbingan dan sidang)

## 1. Arsitektur tiga lapis

```
Browser (Blade + JS)  ->  Laravel (route, validasi, controller)  ->  MySQL (tabel, view, trigger)
```

| Lapisan | Tugas | Contoh |
|---|---|---|
| Frontend | Menampilkan data, mengirim input ke API | `invoice-pembayaran.js`, `work-order.js` |
| Laravel | Login & peran, validasi input, bentuk respons JSON | `InvoiceController`, `PembayaranController` |
| MySQL | Menghitung total, membuat nomor, **menjaga aturan bisnis** | trigger, view `v_invoice`, `v_pembayaran_order` |

Prinsip utama: **aturan bisnis dijaga di database**, jadi tetap berlaku walaupun data diubah lewat jalur lain
(API, phpMyAdmin, atau aplikasi lain). Laravel hanya menerjemahkan penolakan database menjadi pesan 422
(`app/Exceptions/Handler.php`).

## 2. Alur bisnis dan aturan yang dijaga database

```
Order BARU -> DIKONFIRMASI -> Invoice -> Pembayaran (DP) -> Work Order -> Produksi (8 tahap) -> Selesai
```

| Aturan | Dijaga oleh |
|---|---|
| Invoice hanya untuk order DIKONFIRMASI, harga & ukuran lengkap | trigger `invoice_sebelum_insert` |
| Diskon tidak boleh melebihi subtotal | trigger `invoice_sebelum_insert` |
| Nomor invoice (`<id>_<4 digit HP>`) dan deskripsi dibuat otomatis | trigger `invoice_sebelum_insert` |
| Pembayaran hanya setelah invoice ada, dan tidak melebihi total tagihan | trigger `pembayaran_sebelum_insert` |
| Work Order hanya setelah invoice ada dan DP tercatat | trigger `wo_sebelum_insert` |
| Satu order hanya punya satu invoice dan satu Work Order | `UNIQUE (pesanan_id)` |
| Harga & ukuran terkunci setelah invoice dibuat | trigger pada tabel pesanan/ukuran |

Rumus total tagihan (satu sumber kebenaran, view `v_pembayaran_order`):

```
total = (jumlah ukuran x harga satuan) - diskon + biaya tambahan
```

## 3. Perubahan database (file `database/perubahan/001_invoice_pembayaran_workorder.sql`)

| Perubahan | Alasan |
|---|---|
| `invoice.diskon`, `invoice.biaya_tambahan` | frontend meminta diskon dan ongkir |
| `pembayaran.bukti_bayar` | kolom "Bukti Pembayaran" pada frontend |
| `work_order.desainer`, `work_order.berkas_wo` | kolom desainer dan berkas WO pada frontend |
| view `v_pembayaran_order`, `v_invoice` | total memakai diskon dan biaya tambahan |
| trigger `invoice_sebelum_insert` | tambah aturan diskon <= subtotal |

Sifatnya hanya menambah kolom bernilai bawaan, sehingga data lama tidak berubah.

## 4. Endpoint baru

| Method & URL | Fungsi | Peran |
|---|---|---|
| `GET /api/invoice` | daftar invoice | CS, Owner |
| `GET /api/invoice-siap` | order yang siap diberi invoice (+ rincian ukuran) | CS, Owner |
| `GET /api/pembayaran` | daftar semua pembayaran | CS, Owner |
| `POST /api/pesanan/{id}/pembayaran` | catat pembayaran (+ bukti, + ongkir) dalam satu transaksi | CS, Owner |
| `GET /api/work-order`, `GET /api/work-order-siap` | daftar WO, order siap dibuatkan WO | CS, Owner |
| `POST /api/pesanan/{id}/work-order` | buat WO (file atau tautan) | CS, Owner |
| `DELETE /api/work-order/{id}` | hapus WO (hanya sebelum diteruskan) | CS, Owner |
| `GET/PUT /api/profil`, `PUT /api/profil/kata-sandi` | profil sendiri | semua peran |

Halaman Tracking dan Invoice & Pembayaran di-render server-side oleh `TrackingBoardController`
dan `InvoicePembayaranController` (membaca view database).

## 5. Skenario uji (bisa didemokan saat sidang)

1. Buat invoice dengan diskon lebih besar dari subtotal -> ditolak: "Diskon tidak boleh melebihi subtotal order".
2. Catat pembayaran sebelum invoice dibuat -> ditolak: "Pembayaran hanya bisa dicatat setelah invoice dibuat".
3. Buat Work Order sebelum DP tercatat -> ditolak: "Work Order hanya bisa dibuat setelah DP tercatat".
4. Catat pembayaran melebihi total -> ditolak: "Pembayaran melebihi total tagihan order".
5. Alur normal: invoice -> DP 50% -> Work Order -> teruskan ke produksi -> lihat di Tracking.

Hasil pengujian di MySQL 8 dengan data uji: keempat penolakan bekerja dan alur normal berhasil (total, sisa tagihan, dan status LUNAS ikut terhitung otomatis).

## 6. Sisi pelanggan (halaman publik, tanpa login)

| Halaman | Fungsi | API |
|---|---|---|
| `/order` | Form pesanan 3 langkah | `POST /api/form-order` (dibatasi 10x/menit) |
| `/cek-order?tracking=<kode>` | Cek status pesanan | `GET /api/tracking/{kode}` (dibatasi 30x/menit) |

Keamanan: pelanggan hanya bisa melacak lewat **kode tracking acak 32 karakter** yang dibuat database.
Kode order (mis. `1_7890`) sengaja tidak bisa dipakai karena mudah ditebak.
Data yang dikirim form publik tidak memuat harga (`harga_satuan` dibuang di backend), karena harga ditetapkan CS.

## 7. Statistik halaman CS

Semua angka (Dashboard, Order, Customer) dihitung dari database dengan definisi tunggal `App\Support\AlurOrder`:

| Istilah | Definisi |
|---|---|
| Perlu Verifikasi (tab Order) | order BARU, atau DIKONFIRMASI tetapi belum ada invoice+DP / belum ada Work Order |
| Produksi Berjalan | WO sudah diteruskan, belum sampai Packing atau Packing belum lunas |
| Siap Kirim | di tahap Packing dan sudah lunas |
| SPK Aktif (Customer) | order DIKONFIRMASI yang belum di tahap Selesai |
| Repeat Order | pelanggan dengan lebih dari 1 order, dibagi pelanggan yang pernah order |
| Rata-rata Volume | total pcs dibagi jumlah order (order BATAL tidak dihitung) |
