{{-- Halaman Notifikasi yang SAMA untuk CS, Owner, dan Produksi. Logikanya di resources/js/notifikasi.js --}}
<div class="cs-notification-page" data-nf-page="{{ $peran }}">

    <div class="notification-page-heading">
        <div>
            <h1>Notifikasi</h1>
            <p>{{ $deskripsi }}</p>
        </div>

        <button type="button" class="btn-mark-all" data-nf-semua>
            Tandai semua sudah dibaca
        </button>
    </div>

    <div class="notification-summary">
        <div class="notification-summary-card">
            <span class="material-symbols-outlined">notifications</span>
            <div>
                <p>Notifikasi Aktif</p>
                <h3 data-nf-total>0</h3>
            </div>
        </div>

        <div class="notification-summary-card">
            <span class="material-symbols-outlined">mark_email_unread</span>
            <div>
                <p>Belum Dibaca</p>
                <h3 data-nf-belum>0</h3>
            </div>
        </div>

        <div class="notification-summary-card">
            <span class="material-symbols-outlined">check_circle</span>
            <div>
                <p>Sudah Dibaca</p>
                <h3 data-nf-sudah>0</h3>
            </div>
        </div>
    </div>

    <div class="notification-filter">
        <div class="notification-filter-tabs">
            <button class="active" type="button" data-nf-tab="semua">Semua</button>
            <button type="button" data-nf-tab="belum">Belum Dibaca</button>
            <button type="button" data-nf-tab="sudah">Sudah Dibaca</button>
            <button type="button" data-nf-tab="riwayat">Riwayat</button>
        </div>

        <select aria-label="Filter kategori notifikasi" data-nf-kategori>
            <option value="semua">Semua Kategori</option>
        </select>
    </div>

    <div class="notification-list-page" data-nf-daftar>
        <p class="notification-empty">Memuat notifikasi...</p>
    </div>

    <p class="nf-catatan">
        Notifikasi aktif mengikuti kondisi data saat ini. Bila masalahnya sudah selesai, notifikasi pindah ke tab
        Riwayat dan disimpan 90 hari. Waktu yang tampil adalah saat pertama kali terdeteksi sistem.
    </p>
</div>
