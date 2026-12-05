@extends('layout.owner')
@section('title','Keuangan & Arus Kas | Owner')
@section('content')
@vite('resources/css/owner/keuangan.css')

<main class="owner-main" data-owner-table-page>
 <div class="owner-page-heading"><div><h1>Keuangan & Arus Kas</h1><p>Catat pengeluaran aktual berdasarkan struk atau bukti pembayaran.</p></div><div class="owner-actions"><button class="owner-btn" data-open-modal="finance-modal"><span class="material-symbols-outlined">add</span>Catat Pengeluaran</button></div></div>
 <p id="k-feedback" style="font-size:12px;margin:0 0 10px" aria-live="polite"></p>
 <section class="owner-grid owner-metrics">
  <article class="owner-card owner-metric"><div class="om-top"><span>Total Pemasukan</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-pemasukan">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-pemasukan-note">Order lunas &amp; selesai</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Total Pengeluaran</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-pengeluaran">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-bulan-note">&nbsp;</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Saldo Kas</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-saldo">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-saldo-note">Uang diterima − pengeluaran</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Piutang Berjalan</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-piutang">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-piutang-note">&nbsp;</span></div></article>
 </section>
 <section class="owner-card owner-panel finance-panel">
  <div class="owner-panel-heading"><div><h2>Arus Kas Bulanan</h2><p>Perbandingan kas masuk dari pembayaran order dan pengeluaran aktual</p></div><span class="owner-badge" id="finance-caption"></span></div>
  <div class="finance-controls"><label for="finance-period">Periode akhir</label><input id="finance-period" type="month"><select id="finance-range" aria-label="Rentang periode"><option value="3">3 bulan</option><option value="6" selected>6 bulan</option><option value="12">12 bulan</option></select></div>
  <div class="finance-chart-scroll"><svg id="finance-chart" class="finance-svg" role="img" aria-label="Grafik garis arus kas bulanan" viewBox="0 0 960 330"></svg></div>
  <div class="finance-legend"><span><i class="finance-dot" style="background:#247342"></i>Uang masuk (+)</span><span><i class="finance-dot" style="background:#a31b1b"></i>Pengeluaran (−)</span></div>
 </section>

 <section class="owner-card"><div class="owner-toolbar"><label class="owner-search"><span class="material-symbols-outlined">search</span><input id="owner-search" placeholder="Cari transaksi, invoice, atau customer..."></label><div class="owner-filters" data-filters><button class="owner-filter active" data-filter="all">Semua</button><button class="owner-filter" data-filter="masuk">Pemasukan</button><button class="owner-filter" data-filter="keluar">Pengeluaran</button><button class="owner-filter" data-filter="piutang">Piutang</button></div></div>
 <div class="owner-table-wrap"><table class="owner-table" id="owner-data-table"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Referensi</th><th>Kategori</th><th>Metode</th><th>Jumlah</th><th>Bukti</th><th>Status</th></tr></thead><tbody id="k-rows"><tr><td colspan="8">Memuat data...</td></tr></tbody></table></div><div class="owner-table-footer"><span id="owner-table-count">&nbsp;</span><span>Pengeluaran dicatat sesuai nominal pada struk. Bensin dan biaya bantuan dicatat terpisah sebagai operasional.</span></div></section>

 <div class="owner-modal" id="finance-modal"><div class="owner-modal-backdrop" data-close-modal></div><section class="owner-modal-content finance-modal-content"><button type="button" class="owner-modal-close" data-close-modal aria-label="Tutup"><span class="material-symbols-outlined">close</span></button>
  <h2 style="font-size:16px;font-weight:700">Catat Pengeluaran</h2>
  <p class="finance-form-note">Masukkan nominal sesuai struk. Bensin, ongkos, dan biaya bantuan dicatat sebagai pengeluaran terpisah.</p>
  <form class="owner-form-grid" id="finance-form" enctype="multipart/form-data" novalidate>
   <div class="owner-field"><label for="finance-tanggal">Tanggal *</label><input type="date" name="tanggal" id="finance-tanggal" required></div>
   <div class="owner-field"><label for="finance-kategori">Kategori *</label><select name="kategori" id="finance-kategori" required>
    <option value="PRODUKSI" selected>Pembelian Bahan</option><option value="VENDOR">Vendor</option>
    <option value="OPERASIONAL">Operasional (bensin/ongkos)</option><option value="GAJI">Gaji</option><option value="LAINNYA">Lainnya</option>
   </select></div>
   <div class="owner-field"><label for="finance-metode">Metode pembayaran</label><select name="metode" id="finance-metode"><option value="">Pilih metode</option><option>Tunai</option><option>Transfer</option><option>QRIS</option><option>Lainnya</option></select></div>
   <div class="owner-field"><label for="finance-jumlah">Total pengeluaran (Rp) *</label><input type="number" name="jumlah" id="finance-jumlah" min="1" step="1" required inputmode="numeric"></div>

   <fieldset class="full finance-purchase" id="finance-purchase" hidden>
    <legend>Detail pembelian bahan</legend>
    <div class="owner-form-grid finance-purchase-grid">
     <div class="owner-field"><label for="finance-tahap">Tahap produksi</label><select name="tahap" id="finance-tahap"></select></div>
     <div class="owner-field"><label for="finance-bahan">Nama bahan</label><select name="bahan" id="finance-bahan"></select></div>
     <div class="owner-field full" id="finance-bahan-lain-wrap" hidden><label for="finance-bahan-lain">Nama bahan lain</label><input name="bahan_lain" id="finance-bahan-lain" maxlength="100" placeholder="Contoh: Plastik packing 30x40"></div>
     <div class="owner-field"><label for="finance-qty">Jumlah dibeli</label><input type="number" name="qty" id="finance-qty" min="0" step="any" inputmode="decimal"></div>
     <div class="owner-field"><label for="finance-satuan">Satuan</label><select name="satuan" id="finance-satuan"><option value="meter">Meter</option><option value="pcs">Pcs</option><option value="unit">Unit</option><option value="roll">Roll</option><option value="kg">Kg</option><option value="box">Box</option></select></div>
     <div class="owner-field full"><label for="finance-supplier">Supplier / toko</label><input name="supplier" id="finance-supplier" list="finance-supplier-list" maxlength="100" placeholder="Nama supplier atau toko"><datalist id="finance-supplier-list"></datalist></div>
    </div>
   </fieldset>

   <div class="owner-field full"><label for="finance-keterangan">Keterangan *</label><input name="keterangan" id="finance-keterangan" required maxlength="255" placeholder="Contoh: Biaya listrik workshop"></div>

   <div class="owner-field full">
    <label for="finance-bukti">Foto struk / nota</label>
    <input type="file" name="bukti" id="finance-bukti" accept="image/*">
    <small class="finance-file-hint">Format gambar (JPG, PNG), maksimal 5 MB. Opsional.</small>
    <div class="finance-preview" id="finance-preview" hidden><img alt="Pratinjau struk" id="finance-preview-img"><button type="button" id="finance-preview-clear">Hapus foto</button></div>
   </div>

   <p class="full" id="finance-modal-msg" role="alert" style="font-size:12px;margin:0"></p>
   <div class="owner-modal-actions full"><button type="button" class="owner-btn-light" data-close-modal>Batal</button><button class="owner-btn" type="submit" id="finance-submit">Simpan</button></div>
  </form></section></div>
</main>

@vite('resources/js/owner/keuangan.js')
@endsection
