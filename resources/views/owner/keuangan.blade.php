@extends('layout.owner')
@section('title','Keuangan & Arus Kas | Owner')
@section('content')
@vite('resources/css/owner/keuangan.css')

<main class="owner-main" data-owner-table-page>
 <div class="owner-page-heading"><div><h1>Keuangan & Arus Kas</h1><p>Ringkasan pemasukan, pengeluaran, piutang, dan transaksi usaha.</p></div><div class="owner-actions"><button class="owner-btn" data-open-modal="finance-modal"><span class="material-symbols-outlined">add</span>Catat Pengeluaran</button></div></div>
 <p id="k-feedback" style="font-size:12px;margin:0 0 10px" aria-live="polite"></p>
 <section class="owner-grid owner-metrics">
  <article class="owner-card owner-metric"><div class="om-top"><span>Total Pemasukan</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-pemasukan">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-pemasukan-note">Order lunas &amp; selesai</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Total Pengeluaran</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-pengeluaran">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-bulan-note">&nbsp;</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Saldo Kas</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-saldo">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-saldo-note">Uang diterima − pengeluaran</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Piutang Berjalan</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong id="k-piutang">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span id="k-piutang-note">&nbsp;</span></div></article>
 </section>
 <section class="owner-card owner-panel finance-panel">
  <div class="owner-panel-heading"><div><h2>Arus Kas Bulanan</h2><p>Perbandingan uang masuk (pembayaran order) dan pengeluaran</p></div><span class="owner-badge" id="finance-caption"></span></div>
  <div class="finance-controls"><label for="finance-period">Periode akhir</label><input id="finance-period" type="month"><select id="finance-range" aria-label="Rentang periode"><option value="3">3 bulan</option><option value="6" selected>6 bulan</option><option value="12">12 bulan</option></select></div>
  <div class="finance-chart-scroll"><svg id="finance-chart" class="finance-svg" role="img" aria-label="Grafik garis arus kas bulanan" viewBox="0 0 960 330"></svg></div>
  <div class="finance-legend"><span><i class="finance-dot" style="background:#247342"></i>Uang masuk (+)</span><span><i class="finance-dot" style="background:#a31b1b"></i>Pengeluaran (−)</span></div>
 </section>

 <section class="owner-card"><div class="owner-toolbar"><label class="owner-search"><span class="material-symbols-outlined">search</span><input id="owner-search" placeholder="Cari transaksi, invoice, atau customer..."></label><div class="owner-filters" data-filters><button class="owner-filter active" data-filter="all">Semua</button><button class="owner-filter" data-filter="masuk">Pemasukan</button><button class="owner-filter" data-filter="keluar">Pengeluaran</button><button class="owner-filter" data-filter="piutang">Piutang</button></div></div>
 <div class="owner-table-wrap"><table class="owner-table" id="owner-data-table"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Referensi</th><th>Kategori</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead><tbody id="k-rows"><tr><td colspan="7">Memuat data...</td></tr></tbody></table></div><div class="owner-table-footer"><span id="owner-table-count">&nbsp;</span><span>Data dari database. Pemasukan tercatat otomatis dari pembayaran order di halaman CS.</span></div></section>

 <div class="owner-modal" id="finance-modal"><div class="owner-modal-backdrop" data-close-modal></div><section class="owner-modal-content"><button class="owner-modal-close" data-close-modal><span class="material-symbols-outlined">close</span></button><h2 style="font-size:16px;font-weight:700">Catat Pengeluaran</h2><form class="owner-form-grid" id="finance-form"><div class="owner-field"><label>Tanggal</label><input type="date" name="tanggal" required></div><div class="owner-field"><label>Kategori</label><select name="kategori" id="finance-kategori" required></select></div><div class="owner-field full"><label>Keterangan</label><input name="keterangan" required maxlength="255" placeholder="Contoh: Biaya listrik workshop"></div><div class="owner-field"><label>Jumlah (Rp)</label><input type="number" name="jumlah" min="1" step="1" required></div><p class="full" id="finance-modal-msg" style="font-size:12px;margin:0"></p><div class="owner-modal-actions full"><button type="button" class="owner-btn-light" data-close-modal>Batal</button><button class="owner-btn" type="submit">Simpan</button></div></form></section></div>
</main>

@vite('resources/js/owner/keuangan.js')
@endsection
