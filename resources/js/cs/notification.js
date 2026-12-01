import { api, esc } from './api.js';

// Halaman Notifikasi CS: data dari GET /api/notifikasi (view v_notifikasi).
// View itu menghitung kondisi saat ini (tanpa tanggal & tanpa status dibaca),
// jadi status "sudah dilihat" disimpan per browser di localStorage.

const JENIS = {
    ORDER_BARU:         { kategori: 'pesanan',    judul: 'Pesanan Baru Masuk',          ikon: 'shopping_bag',   kelas: 'order' },
    PERLU_DILENGKAPI:   { kategori: 'pesanan',    judul: 'Data Pesanan Belum Lengkap',  ikon: 'edit_note',      kelas: 'order' },
    DEADLINE_DEKAT:     { kategori: 'pesanan',    judul: 'Deadline Mendekati',          ikon: 'schedule',       kelas: 'order' },
    PEMBAYARAN:         { kategori: 'pembayaran', judul: 'Pembayaran Belum Lunas',      ikon: 'payments',       kelas: 'payment' },
    REVISI_QC:          { kategori: 'produksi',   judul: 'Perlu Revisi dari QC',        ikon: 'precision_manufacturing', kelas: 'production' },
    STOK_MENIPIS:       { kategori: 'produksi',   judul: 'Stok Bahan Menipis',          ikon: 'inventory_2',    kelas: 'production' },
    PEMBELIAN_MENUNGGU: { kategori: 'produksi',   judul: 'Pengajuan Pembelian',         ikon: 'shopping_cart',  kelas: 'production' },
    ORDER_SELESAI:      { kategori: 'pengiriman', judul: 'Pesanan Siap Diserahkan',     ikon: 'local_shipping', kelas: 'delivery' },
};
const DEFAULT = { kategori: 'pesanan', judul: 'Notifikasi', ikon: 'notifications', kelas: 'order' };
// Jenis yang pesanan_id-nya menunjuk ke order (sisanya menunjuk bahan/pembelian).
const PUNYA_ORDER = new Set(['ORDER_BARU', 'PERLU_DILENGKAPI', 'DEADLINE_DEKAT', 'PEMBAYARAN', 'REVISI_QC', 'ORDER_SELESAI']);

document.addEventListener('DOMContentLoaded', async () => {
    const daftar = document.getElementById('notificationList');
    if (!daftar) return;

    const tombolStatus = document.querySelectorAll('.notification-filter-tabs button');
    const pilihKategori = document.querySelector('.notification-filter select');
    const tombolSemua = document.querySelector('.btn-mark-all');
    // Angka ringkasan: pakai atribut data-notif-* kalau ada di HTML; kalau tidak,
    // pakai urutan kartu ringkasan di desain (1 = total, 2 = baru, 3 = sudah dilihat).
    const kartuAngka = document.querySelectorAll('.notification-summary-card h3');
    const angka = {
        total: document.querySelector('[data-notif-total]') || kartuAngka[0] || null,
        baru: document.querySelector('[data-notif-baru]') || kartuAngka[1] || null,
        dilihat: document.querySelector('[data-notif-dilihat]') || kartuAngka[2] || null,
    };

    let items = [];
    let statusAktif = 'Semua';
    let kunciSimpan = 'presma:notif-dibaca';
    let dibaca = new Set();

    const simpan = () => {
        try { localStorage.setItem(kunciSimpan, JSON.stringify([...dibaca])); } catch (e) { /* abaikan */ }
    };
    const muat = () => {
        try { dibaca = new Set(JSON.parse(localStorage.getItem(kunciSimpan) || '[]')); } catch (e) { dibaca = new Set(); }
    };

    const idItem = (n) => [n.jenis, n.pesanan_id, n.pesan].join('|');
    const info = (n) => JENIS[n.jenis] || DEFAULT;

    function linkAksi(n) {
        if (PUNYA_ORDER.has(n.jenis) && n.pesanan_id) {
            return (daftar.dataset.detailUrl || '/cs/order/detail') + '?id=' + encodeURIComponent(n.pesanan_id);
        }
        return null;
    }

    function ringkasan() {
        const baru = items.filter((n) => !dibaca.has(idItem(n))).length;
        if (angka.total) angka.total.textContent = items.length;
        if (angka.baru) angka.baru.textContent = baru;
        if (angka.dilihat) angka.dilihat.textContent = items.length - baru;
        if (tombolSemua) {
            tombolSemua.disabled = baru === 0;
            tombolSemua.textContent = baru === 0 ? 'Semua sudah dilihat' : 'Tandai semua sudah dilihat';
        }
    }

    function render() {
        const kategori = (pilihKategori?.value || 'semua').toLowerCase();
        const tampil = items.filter((n) => {
            const baru = !dibaca.has(idItem(n));
            if (statusAktif === 'Baru' && !baru) return false;
            if (statusAktif === 'Sudah Dilihat' && baru) return false;
            return kategori === 'semua' || kategori === '' || info(n).kategori === kategori;
        });

        if (!tampil.length) {
            daftar.innerHTML = '<p class="notification-empty">' +
                (items.length ? 'Tidak ada notifikasi untuk filter ini.' : 'Belum ada notifikasi.') + '</p>';
            ringkasan();
            return;
        }

        daftar.innerHTML = tampil.map((n) => {
            const i = info(n);
            const baru = !dibaca.has(idItem(n));
            const link = linkAksi(n);
            return `
            <div class="notification-card${baru ? ' unread' : ''}" data-category="${esc(i.kategori)}" data-key="${esc(idItem(n))}">
                <div class="notification-card-icon ${esc(i.kelas)}">
                    <span class="material-symbols-outlined">${esc(i.ikon)}</span>
                </div>
                <div class="notification-card-content">
                    <div class="notification-card-title">
                        <h3>${esc(i.judul)}</h3>
                        ${baru ? '<span class="new-label">Baru</span>' : ''}
                    </div>
                    <p>${esc(n.pesan)}</p>
                </div>
                ${link ? `<a href="${esc(link)}" class="notification-action" data-notif-link>Lihat Pesanan</a>` : ''}
            </div>`;
        }).join('');
        ringkasan();
    }

    // Klik "Lihat Pesanan" => dianggap sudah dilihat.
    daftar.addEventListener('click', (e) => {
        const a = e.target.closest('[data-notif-link]');
        const kartu = e.target.closest('.notification-card');
        if (a && kartu) { dibaca.add(kartu.dataset.key); simpan(); }
    });

    tombolStatus.forEach((tombol) => tombol.addEventListener('click', () => {
        tombolStatus.forEach((t) => t.classList.remove('active'));
        tombol.classList.add('active');
        statusAktif = tombol.textContent.trim();
        render();
    }));
    pilihKategori?.addEventListener('change', render);
    tombolSemua?.addEventListener('click', () => {
        items.forEach((n) => dibaca.add(idItem(n)));
        simpan();
        render();
    });

    try {
        const user = await api('/user').catch(() => null);
        if (user?.id) kunciSimpan = 'presma:notif-dibaca:' + user.id;
        muat();
        const hasil = await api('/notifikasi');
        items = Array.isArray(hasil.data) ? hasil.data : [];
        // Buang catatan "dibaca" yang kondisinya sudah tidak ada lagi.
        const aktif = new Set(items.map(idItem));
        dibaca = new Set([...dibaca].filter((k) => aktif.has(k)));
        simpan();
        render();
    } catch (err) {
        daftar.innerHTML = '<p class="notification-empty">' + esc(err.message || 'Gagal memuat notifikasi.') + '</p>';
    }
});
