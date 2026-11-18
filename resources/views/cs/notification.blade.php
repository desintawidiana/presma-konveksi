@extends('layout.cs')

@section('title', 'Notifications | Presma Konveksi')

@section('content')

<div class="cs-notification-page">

        <div class="notification-page-heading">
            <div>
                <h1>Notifikasi</h1>
                <p>Pantau informasi terbaru dan aktivitas pesanan.</p>
            </div>

            <button type="button" class="btn-mark-all">
                Tandai semua sudah dilihat
            </button>
        </div>

        <!-- Ringkasan -->
        <div class="notification-summary">
            <div class="notification-summary-card">
                <span class="material-symbols-outlined">notifications</span>
                <div>
                    <p>Total Notifikasi</p>
                    <h3 data-notif-total>0</h3>
                </div>
            </div>

            <div class="notification-summary-card">
                <span class="material-symbols-outlined">mark_email_unread</span>
                <div>
                    <p>Notifikasi Baru</p>
                    <h3 data-notif-baru>0</h3>
                </div>
            </div>

            <div class="notification-summary-card">
                <span class="material-symbols-outlined">check_circle</span>
                <div>
                    <p>Sudah Dilihat</p>
                    <h3 data-notif-dilihat>0</h3>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="notification-filter">
            <div class="notification-filter-tabs">
                <button class="active" type="button">Semua</button>
                <button type="button">Baru</button>
                <button type="button">Sudah Dilihat</button>
            </div>

            <select aria-label="Filter jenis notifikasi">
                <option value="semua">Semua Kategori</option>
                <option value="pesanan">Pesanan</option>
                <option value="pembayaran">Pembayaran</option>
                <option value="produksi">Produksi</option>
                <option value="pengiriman">Pengiriman</option>
            </select>
        </div>

        <!-- Daftar Notifikasi -->
        <div class="notification-list-page" id="notificationList"
             data-order-url="{{ route('cs.order') }}"
             data-detail-url="{{ route('cs.order.detail') }}">
            <p class="notification-empty" data-notif-status>Memuat notifikasi...</p>
        </div>
    </div>
@endsection
