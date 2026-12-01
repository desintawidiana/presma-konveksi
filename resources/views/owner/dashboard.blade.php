
@extends('layout.owner')

@section('title', 'Dashboard Owner | Presma Operations')

@section('content')
<main class="owner-main owner-dashboard-page">

    {{-- HEADER --}}
    <div class="owner-page-heading dashboard-heading">
        <div>
            <h1>Dashboard</h1>
            <p>Ringkasan menyeluruh operasional Presma Konveksi.</p>
        </div>

        <div class="owner-actions">
            <span class="owner-badge">Periode: November 2026</span>
            <a class="owner-btn-light" href="{{ route('owner.laporan') }}">
                Lihat Laporan
            </a>
        </div>
    </div>

    {{-- STATISTIK UTAMA --}}
    <section class="owner-grid owner-metrics dashboard-metrics">
        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Order Aktif
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">shopping_bag</span>
                </span>
            </div>
            <strong>64</strong>
            <small>Pesanan berjalan seluruh tim</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Dalam Produksi
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">precision_manufacturing</span>
                </span>
            </div>
            <strong>24</strong>
            <small>3 pesanan mendekati deadline</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Pendapatan Bulan Ini
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>
            <strong>Rp 186,4 jt</strong>
            <small>88,7% dari target Rp 210 jt</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Stok Perlu Perhatian
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">inventory_2</span>
                </span>
            </div>
            <strong>7</strong>
            <small>5 bahan penting menipis, 2 habis</small>
        </article>
    </section>

    {{-- RINGKASAN OPERASIONAL DAN KEUANGAN --}}
    <section class="dashboard-middle-grid">

        <section class="owner-card owner-panel">
            <div class="owner-panel-heading">
                <div>
                    <h2>Ringkasan Operasional</h2>
                    <p>Distribusi pekerjaan dan status tim saat ini</p>
                </div>
                <a class="owner-panel-link" href="{{ route('owner.produksi') }}">
                    Detail produksi →
                </a>
            </div>

            <div class="dashboard-status-list">
                <div class="dashboard-status-item">
                    <div>
                        <small>Pesanan Baru</small>
                        <strong>12</strong>
                    </div>
                    <span class="owner-badge orange">Perlu verifikasi</span>
                    <div class="dashboard-status-track orange-track">
                        <span style="width:19%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Dalam Produksi</small>
                        <strong>24</strong>
                    </div>
                    <span class="owner-badge blue">Berjalan</span>
                    <div class="dashboard-status-track blue-track">
                        <span style="width:38%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Menunggu QC</small>
                        <strong>5</strong>
                    </div>
                    <span class="owner-badge orange">Perlu diperiksa</span>
                    <div class="dashboard-status-track orange-track">
                        <span style="width:8%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Selesai</small>
                        <strong>23</strong>
                    </div>
                    <span class="owner-badge green">Siap / terkirim</span>
                    <div class="dashboard-status-track green-track">
                        <span style="width:36%"></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="owner-card owner-panel">
            <div class="owner-panel-heading">
                <div>
                    <h2>Ringkasan Keuangan</h2>
                    <p>November 2026</p>
                </div>
                <a href="{{ route('owner.keuangan') }}" class="owner-panel-link">
                    Detail →
                </a>
            </div>

            <div class="owner-stat-list">
                <div class="owner-stat-row">
                    <div>
                        <span>Total Pemasukan</span>
                        <b>Rp 186.400.000</b>
                    </div>
                    <div class="owner-progress">
                        <span style="width:88.7%"></span>
                    </div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Pengeluaran</span>
                        <b>Rp 104.300.000</b>
                    </div>
                    <div class="owner-progress">
                        <span style="width:56%"></span>
                    </div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Piutang Berjalan</span>
                        <b>Rp 32.500.000</b>
                    </div>
                    <div class="owner-progress">
                        <span style="width:35%"></span>
                    </div>
                </div>
            </div>

            <div class="owner-note dashboard-net-income">
                Saldo bersih operasional:
                <b>Rp 82.100.000</b>
            </div>
        </section>

    </section>

    {{-- ORDER TERBARU DAN PERLU PERHATIAN --}}
    <section class="dashboard-lower-grid">

        <section class="owner-card dashboard-order-card">
            <div class="owner-panel owner-panel-heading">
                <div>
                    <h2>Order Terbaru & Perlu Perhatian</h2>
                    <p>Monitoring pesanan aktif dari Customer Service dan Produksi</p>
                </div>
                <a href="{{ route('owner.order') }}" class="owner-panel-link">
                    Semua order →
                </a>
            </div>

            <div class="owner-table-wrap">
                <table class="owner-table dashboard-table">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Customer / Produk</th>
                            <th>PJ CS</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>PIC Produksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="owner-code">ORD-2026-0342</td>
                            <td>
                                <strong>BEM FT UGM</strong>
                                <span class="owner-subtext">Korsa PDH Nagata Drill · 350 pcs</span>
                            </td>
                            <td>Killa</td>
                            <td>28 Nov 2026</td>
                            <td><span class="owner-badge blue">Jahit</span></td>
                            <td>Dimas Saputra</td>
                        </tr>
                    
                        <tr>
                            <td class="owner-code">ORD-2026-0338</td>
                            <td>
                                <strong>HIMASISKO Undip</strong>
                                <span class="owner-subtext">Jaket Bomber · 150 pcs</span>
                            </td>
                            <td>Destiyana</td>
                            <td>25 Nov 2026</td>
                            <td><span class="owner-badge blue">Cutting</span></td>
                            <td>Bambang Prakoso</td>
                        </tr>
                    
                        <tr>
                            <td class="owner-code">ORD-2026-0335</td>
                            <td>
                                <strong>KOMA AMIKOM</strong>
                                <span class="owner-subtext">Kaos Komunitas · 200 pcs</span>
                            </td>
                            <td>Abid</td>
                            <td>22 Nov 2026</td>
                            <td><span class="owner-badge orange">Finishing</span></td>
                            <td>Yuni Kartika</td>
                        </tr>
                    
                        <tr>
                            <td class="owner-code">ORD-2026-0331</td>
                            <td>
                                <strong>BEM FISIP UPN</strong>
                                <span class="owner-subtext">Hoodie Custom · 120 pcs</span>
                            </td>
                            <td>Nama CS</td>
                            <td>21 Nov 2026</td>
                            <td><span class="owner-badge orange">Menunggu QC</span></td>
                            <td>Rudi Hartono</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="owner-card owner-panel dashboard-attention-card">
            <div class="owner-panel-heading">
                <div>
                    <h2>Perlu Perhatian</h2>
                    <p>Hal yang memerlukan tindak lanjut Owner</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">inventory</span>
                <div>
                    <b>Permintaan pembelian bahan</b>
                    <p>2 pengajuan bahan menunggu persetujuan.</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">event_busy</span>
                <div>
                    <b>Deadline mendekat</b>
                    <p>3 pesanan perlu dipantau penyelesaiannya.</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">receipt_long</span>
                <div>
                    <b>Invoice belum lunas</b>
                    <p>8 invoice masih memiliki sisa pembayaran.</p>
                </div>
            </div>
        </section>

    </section>

    {{-- PENGAJUAN PEMBELIAN --}}
    <section class="owner-card dashboard-purchase-card">
        <div class="owner-panel owner-panel-heading">
            <div>
                <h2>Pengajuan Pembelian Bahan</h2>
                <p>Pengajuan dari tim Produksi yang memerlukan keputusan Owner.</p>
            </div>
            <span class="owner-badge orange">2 Menunggu</span>
        </div>

        <div class="owner-table-wrap">
            <table class="owner-table dashboard-table" id="owner-purchase-table">
                <thead>
                    <tr>
                        <th>No. Pengajuan</th>
                        <th>Bahan</th>
                        <th>Jumlah</th>
                        <th>Pengaju</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi Owner</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="owner-code">PB-2026-009</td>
                        <td><strong>Kain Taslan</strong></td>
                        <td>50 meter</td>
                        <td>Produksi Presma</td>
                        <td>Stok 18 meter, di bawah minimum</td>
                        <td>
                            <span class="owner-badge orange" data-purchase-status>Menunggu</span>
                        </td>
                        <td class="dashboard-action-cell">
                            <button class="owner-btn-light owner-approve" type="button">Setujui</button>
                            <button class="owner-btn-light owner-reject" type="button">Tolak</button>
                        </td>
                    </tr>

                    <tr>
                        <td class="owner-code">PB-2026-010</td>
                        <td><strong>Resleting YKK 60 cm</strong></td>
                        <td>100 pcs</td>
                        <td>Produksi Presma</td>
                        <td>Stok 12 pcs, kebutuhan WO berjalan</td>
                        <td>
                            <span class="owner-badge orange" data-purchase-status>Menunggu</span>
                        </td>
                        <td class="dashboard-action-cell">
                            <button class="owner-btn-light owner-approve" type="button">Setujui</button>
                            <button class="owner-btn-light owner-reject" type="button">Tolak</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

</main>
@endsection
