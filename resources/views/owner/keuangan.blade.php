@extends('layout.owner')
@section('title','Keuangan & Arus Kas | Owner')
@section('content')
@vite('resources/css/owner/keuangan.css')

<main class="owner-main" data-owner-table-page>
 <div class="owner-page-heading"><div><h1>Keuangan & Arus Kas</h1><p>Ringkasan pemasukan, pengeluaran, piutang, dan transaksi usaha.</p></div><div class="owner-actions"><button class="owner-btn" data-open-modal="finance-modal"><span class="material-symbols-outlined">add</span>Catat Transaksi</button></div></div>
 <section class="owner-grid owner-metrics">
  <article class="owner-card owner-metric"><div class="om-top"><span>Total Pemasukan</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong>Rp 186,4 jt</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>November 2026</div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Total Pengeluaran</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong>Rp 104,3 jt</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>November 2026</div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Saldo Bersih</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong>Rp 82,1 jt</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span><span class="owner-badge green" style="font-size: 10px;">Positif</span></div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Piutang Berjalan</span><span class="om-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="om-value"><strong>Rp 32,5 jt</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>8 invoice belum lunas</div></article>
 </section>
 <section class="owner-card owner-panel finance-panel">
  <div class="owner-panel-heading"><div><h2>Arus Kas Bulanan</h2><p>Perbandingan pemasukan dan pengeluaran · data demo</p></div><span class="owner-badge" id="finance-caption"></span></div>
  <div class="finance-controls"><label for="finance-period">Periode akhir</label><input id="finance-period" type="month" value="2026-11"><select id="finance-range" aria-label="Rentang periode"><option value="3">3 bulan</option><option value="6" selected>6 bulan</option><option value="12">12 bulan</option></select></div>
  
@vite('resources/css/owner/keuangan.css')
<div class="finance-chart-scroll"><svg id="finance-chart" class="finance-svg" role="img" aria-label="Grafik garis arus kas bulanan" viewBox="0 0 960 330"></svg></div>
<div class="finance-legend"><span><i class="finance-dot" style="background:#247342"></i>Pemasukan (+)</span><span><i class="finance-dot" style="background:#a31b1b"></i>Pengeluaran (−)</span></div>
@vite('resources/js/owner/keuangan.js')
 </section>
 
 <section class="owner-card"><div class="owner-toolbar"><label class="owner-search"><span class="material-symbols-outlined">search</span><input id="owner-search" placeholder="Cari transaksi, invoice, atau customer..."></label><div class="owner-filters" data-filters><button class="owner-filter active" data-filter="all">Semua</button><button class="owner-filter" data-filter="masuk">Pemasukan</button><button class="owner-filter" data-filter="keluar">Pengeluaran</button><button class="owner-filter" data-filter="piutang">Piutang</button></div></div>
 <div class="owner-table-wrap"><table class="owner-table" id="owner-data-table"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Referensi</th><th>Kategori</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead><tbody>
 <tr data-state="masuk"><td>24 Nov 2026</td><td><strong>DP Korsa PDH BEM FT UGM</strong></td><td>INV-2026-0342</td><td>Pembayaran Order</td><td>Transfer</td><td style="color:#247342;font-weight:700">+ Rp 12.500.000</td><td><span class="owner-badge green">Terverifikasi</span></td></tr>
 <tr data-state="keluar"><td>23 Nov 2026</td><td><strong>Pembelian kain drill</strong></td><td>PB-2026-008</td><td>Bahan Baku</td><td>Transfer</td><td style="color:#a31b1b;font-weight:700">− Rp 4.250.000</td><td><span class="owner-badge green">Disetujui</span></td></tr>
 <tr data-state="piutang"><td>22 Nov 2026</td><td><strong>Pelunasan Kaos Komunitas</strong></td><td>INV-2026-0335</td><td>Piutang</td><td>—</td><td>Rp 8.000.000</td><td><span class="owner-badge orange">Menunggu</span></td></tr>
 <tr data-state="keluar"><td>20 Nov 2026</td><td><strong>Biaya operasional workshop</strong></td><td>OPS-2026-011</td><td>Operasional</td><td>Cash</td><td style="color:#a31b1b;font-weight:700">− Rp 1.200.000</td><td><span class="owner-badge green">Tercatat</span></td></tr>
 </tbody></table></div><div class="owner-table-footer"><span>Riwayat transaksi contoh</span><span>Data demo belum masuk pembukuan SQL</span></div></section>
 
 <div class="owner-modal" id="finance-modal"><div class="owner-modal-backdrop" data-close-modal></div><section class="owner-modal-content"><button class="owner-modal-close" data-close-modal><span class="material-symbols-outlined">close</span></button><h2 style="font-size:16px;font-weight:700">Catat Transaksi (Demo)</h2><form class="owner-form-grid" data-demo-form><div class="owner-field"><label>Jenis Transaksi</label><select><option>Pemasukan</option><option>Pengeluaran</option></select></div><div class="owner-field"><label>Tanggal</label><input type="date" value="2026-11-24"></div><div class="owner-field full"><label>Keterangan</label><input required placeholder="Keterangan transaksi"></div><div class="owner-field"><label>Kategori</label><input placeholder="Operasional / Bahan / Order"></div><div class="owner-field"><label>Jumlah (Rp)</label><input type="number" min="1" required></div><div class="owner-modal-actions full"><button type="button" class="owner-btn-light" data-close-modal>Batal</button><button class="owner-btn">Simpan Demo</button></div></form></section></div>
</main>
@endsection