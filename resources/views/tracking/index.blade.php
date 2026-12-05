@extends(auth()->user()->peran === 'OWNER' ? 'layout.owner' : (auth()->user()->peran === 'PRODUKSI' ? 'layout.produksi' : 'layout.cs'))

@section('title', 'Order Tracking | Presma Konveksi')

@section('content')
    @php
        // Data ($stages dan $orders) dikirim oleh TrackingBoardController dari database.
@endphp
<div class="tracking-page w-full pt-11 px-space-xl py-space-lg bg-surface">
        <section class="tracking-hero">
            <div class="tracking-hero-copy">
                <h1>Tracking Order</h1>
                <p>Pantau posisi pesanan dari konfirmasi awal hingga siap diambil atau dikirim.</p>
            </div>
            <div class="tracking-summary">
                <div><span
                        class="material-symbols-outlined">receipt_long</span><strong>{{ count($orders) }}</strong><small>Total order</small></div>
                <div><span
                        class="material-symbols-outlined">precision_manufacturing</span><strong>{{ collect($orders)->whereBetween('stage', [3, 6])->count() }}</strong><small>Dalam
                        produksi</small></div>
                <div><span
                        class="material-symbols-outlined">payments</span><strong>{{ collect($orders)->where('stage', 7)->count() }}</strong><small>Tahap packing</small></div>
                <div><span
                        class="material-symbols-outlined">local_shipping</span><strong>{{ collect($orders)->where('stage', 8)->count() }}</strong><small>Selesai</small></div>
            </div>
            <div class="tracking-tools">
                <label class="tracking-search"><span class="material-symbols-outlined">search</span><input
                        id="trackingSearch" type="search"
                        placeholder="Cari nomor order, pemesan, produk, atau akun CS..."></label>
                <select id="trackingFilter" aria-label="Filter tahapan">
                    <option value="all">Semua Tahapan</option>
                    @foreach ($stages as $stage)
                        <option value="{{ $stage['id'] }}">{{ $stage['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <section class="tracking-board-wrap">
            <div class="tracking-board-heading">
                <div>
                    <h2>Alur Pesanan</h2>
                    <p>Setiap stasiun dapat berisi beberapa order atau kosong.</p>
                </div>
                <div class="tracking-board-controls">
                    <span class="tracking-scroll-hint"><span class="material-symbols-outlined">swipe</span> Geser
                        menyamping</span>
                    <div class="tracking-board-nav">
                        <button type="button" id="trackingPrev" aria-label="Geser ke tahap sebelumnya" disabled><span
                                class="material-symbols-outlined">chevron_left</span></button>
                        <button type="button" id="trackingNext" aria-label="Geser ke tahap berikutnya"><span
                                class="material-symbols-outlined">chevron_right</span></button>
                    </div>
                </div>
            </div>
            <div class="tracking-board" id="trackingBoard">
                @foreach ($stages as $stage)
                    <section class="tracking-column" data-stage="{{ $stage['id'] }}">
                        <header class="tracking-column-head">
                            <div class="tracking-stage-number">STASIUN {{ $stage['id'] }}</div>
                            <div class="tracking-team">{{ $stage['team'] }}</div>
                            <h3>{{ $stage['name'] }}</h3>
                            <p>{{ $stage['desc'] }}</p>
                            <span class="tracking-count">{{ collect($orders)->where('stage', $stage['id'])->count() }}
                                order</span>
                        </header>
                        <div class="tracking-card-list">
                            @forelse(collect($orders)->where('stage',$stage['id']) as $order)
                                <button type="button" class="tracking-order-card"
                                    data-order='@json($order)'>
                                    <span class="tracking-order-code">{{ $order['code'] }}</span>
                                    <strong class="tracking-client">{{ $order['client'] }}</strong>
                                    <span class="tracking-product">{{ $order['qty'] }} · {{ $order['product'] }}</span>
                                    <span class="tracking-order-status">{{ $order['status'] }}</span>
                                    <span class="tracking-confirmed"><small>Dikonfirmasi
                                            oleh</small><b>{{ $order['confirmed'] }}</b></span>
                                    <span class="tracking-card-open">Lihat detail <span
                                            class="material-symbols-outlined">arrow_forward</span></span>
                                </button>
                            @empty
                                <div class="tracking-column-empty"><span
                                        class="material-symbols-outlined">inbox</span><strong>Belum ada
                                        order</strong><small>Order akan muncul di sini saat memasuki tahap ini.</small>
                                </div>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
            <div class="tracking-no-results" id="trackingNoResults" hidden>Tidak ada order yang sesuai dengan pencarian atau
                filter.</div>
        </section>
    </div>

    <div class="tracking-modal" id="trackingDetailModal" aria-hidden="true">
        <div class="tracking-modal-backdrop" data-close-tracking></div>
        <section class="tracking-modal-panel" role="dialog" aria-modal="true" aria-labelledby="trackingModalTitle">
            <header class="tracking-modal-header">
                <div><small>INFORMASI PESANAN</small>
                    <h2 id="trackingModalTitle">Detail Tracking</h2>
                </div><button type="button" data-close-tracking aria-label="Tutup"><span
                        class="material-symbols-outlined">close</span></button>
            </header>
            <div class="tracking-modal-body">
                <div class="tracking-detail-code" id="detailCode">-</div>
                <div class="tracking-detail-grid">
                    <div><small>Nama Pemesan</small><strong id="detailClient">-</strong></div>
                    <div><small>Produk</small><strong id="detailProduct">-</strong></div>
                    <div><small>Jumlah</small><strong id="detailQty">-</strong></div>
                    <div><small>Tahapan Saat Ini</small><strong id="detailStage">-</strong></div>
                    <div><small>Status</small><strong id="detailStatus">-</strong></div>
                    <div><small>Target Selesai</small><strong id="detailDate">-</strong></div>
                    <div class="tracking-detail-wide"><small>Dikonfirmasi oleh</small><strong
                            id="detailConfirmed">-</strong></div>
                </div>
                <section class="tracking-detail-section">
                    <h3><span class="material-symbols-outlined">description</span> Work Order (WO)</h3>
                    <div id="detailWo" class="tracking-attachment">Belum ada file/link WO.</div>
                </section>
                <section class="tracking-detail-section">
                    <h3><span class="material-symbols-outlined">forum</span> Catatan Pesanan</h3>
                    <div id="detailNotes" class="tracking-notes">
                        <p class="tracking-no-note">Belum ada catatan untuk pesanan ini.</p>
                    </div>
                </section>
            </div>
            <footer class="tracking-modal-footer"><button type="button" data-close-tracking>Tutup</button></footer>
        </section>
    </div>
@endsection
