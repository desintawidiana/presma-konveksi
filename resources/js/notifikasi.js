// Notifikasi seragam untuk CS, Owner, dan Produksi:
//  1) lonceng di header  : [data-nf-bell="PERAN"]   (badge + 5 notifikasi aktif terbaru)
//  2) halaman Notifikasi : [data-nf-page="PERAN"]   (aktif, belum/sudah dibaca, dan riwayat)
// Data dari GET /api/notifikasi; status dibaca disimpan lewat POST /api/notifikasi/dibaca.

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[c]));

const panggil = async (url, opt = {}) => {
    const r = await fetch(url, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        ...opt
    });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.message || `Permintaan gagal (${r.status})`);
    return j;
};

const ambil = (peran, { limit = 0, riwayat = false } = {}) =>
    panggil(`/api/notifikasi?sebagai=${encodeURIComponent(peran)}` + (limit ? `&limit=${limit}` : '') + (riwayat ? '&riwayat=1' : ''));

const tandai = (peran, body, opt = {}) =>
    panggil('/api/notifikasi/dibaca', { method: 'POST', body: JSON.stringify({ sebagai: peran, ...body }), ...opt });

const beritahu = () => window.dispatchEvent(new CustomEvent('nf:berubah'));
const SEGARKAN_MS = 60000;

// ---------------------------------------------------------------- waktu
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const dua = (n) => String(n).padStart(2, '0');

const parse = (s) => (s ? new Date(String(s).replace(' ', 'T')) : null);

// "13.48" untuk hari ini, "2 Des, 13.48" untuk hari lain; tahun ditambahkan bila bukan tahun ini.
const waktuMutlak = (s) => {
    const d = parse(s);
    if (!d || isNaN(d)) return '';
    const jam = `${dua(d.getHours())}.${dua(d.getMinutes())}`;
    const kini = new Date();
    if (d.toDateString() === kini.toDateString()) return `Hari ini, ${jam}`;
    const kemarin = new Date(kini); kemarin.setDate(kini.getDate() - 1);
    if (d.toDateString() === kemarin.toDateString()) return `Kemarin, ${jam}`;
    const tahun = d.getFullYear() === kini.getFullYear() ? '' : ` ${d.getFullYear()}`;
    return `${d.getDate()} ${BULAN[d.getMonth()]}${tahun}, ${jam}`;
};

const waktuRelatif = (s) => {
    const d = parse(s);
    if (!d || isNaN(d)) return '';
    const menit = Math.floor((Date.now() - d.getTime()) / 60000);
    if (menit < 1) return 'baru saja';
    if (menit < 60) return `${menit} menit lalu`;
    const jam = Math.floor(menit / 60);
    if (jam < 24) return `${jam} jam lalu`;
    return '';
};

const labelWaktu = (s) => {
    const rel = waktuRelatif(s);
    return rel ? `${waktuMutlak(s)} · ${rel}` : waktuMutlak(s);
};

// ---------------------------------------------------------------- lonceng
function mulaiLonceng(bell) {
    const peran = bell.dataset.nfBell;
    const badge = bell.querySelector('[data-nf-badge]');
    const hitung = bell.querySelector('[data-nf-count]');
    const daftar = bell.querySelector('[data-nf-list]');

    const isi = async () => {
        try {
            const j = await ambil(peran, { limit: 5 });
            if (badge) {
                badge.textContent = j.belum_dibaca > 9 ? '9+' : j.belum_dibaca;
                badge.classList.toggle('show', j.belum_dibaca > 0);
            }
            if (hitung) hitung.textContent = j.belum_dibaca ? `${j.belum_dibaca} belum dibaca` : 'Semua sudah dibaca';
            if (daftar) {
                daftar.innerHTML = j.data.length
                    ? j.data.map((n) => `
                        <a class="nf-dd-item${n.dibaca ? '' : ' unread'}" href="${esc(n.tautan)}" data-nf-id="${esc(n.id)}">
                            <span class="material-symbols-outlined">${esc(n.ikon)}</span>
                            <div>
                                <b>${esc(n.judul)}</b>
                                <p>${esc(n.pesan)}</p>
                                <small class="nf-dd-time">${esc(labelWaktu(n.waktu))}</small>
                            </div>
                        </a>`).join('')
                    : '<p class="nf-dd-empty">Tidak ada notifikasi aktif.</p>';
            }
        } catch (err) {
            if (daftar) daftar.innerHTML = `<p class="nf-dd-empty">${esc(err.message)}</p>`;
        }
    };

    // Klik notifikasi = dianggap dibaca (keepalive agar tetap terkirim saat pindah halaman).
    daftar?.addEventListener('click', (e) => {
        const a = e.target.closest('[data-nf-id]');
        if (!a) return;
        tandai(peran, { id: Number(a.dataset.nfId) }, { keepalive: true }).catch(() => {});
    });

    window.addEventListener('nf:berubah', isi);
    isi();
    setInterval(isi, SEGARKAN_MS);
}

// ---------------------------------------------------------------- halaman
const LABEL_KATEGORI = {
    pesanan: 'Pesanan', pembayaran: 'Pembayaran', produksi: 'Produksi',
    stok: 'Stok & Pembelian', pengiriman: 'Pengiriman'
};

function mulaiHalaman(halaman) {
    const peran = halaman.dataset.nfPage;
    const daftar = halaman.querySelector('[data-nf-daftar]');
    const tab = halaman.querySelectorAll('[data-nf-tab]');
    const pilih = halaman.querySelector('[data-nf-kategori]');
    const tombolSemua = halaman.querySelector('[data-nf-semua]');
    const angka = {
        total: halaman.querySelector('[data-nf-total]'),
        belum: halaman.querySelector('[data-nf-belum]'),
        sudah: halaman.querySelector('[data-nf-sudah]'),
    };

    let items = [];      // semua catatan (aktif + riwayat)
    let status = 'semua';

    const aktif = () => items.filter((n) => n.aktif);

    const urutAktif = (a, b) =>
        (a.dibaca - b.dibaca) || (a.prioritas - b.prioritas) || String(b.waktu).localeCompare(String(a.waktu));

    const isiKategori = () => {
        const dipilih = pilih.value;
        const ada = [...new Set(items.map((n) => n.kategori))];
        pilih.innerHTML = '<option value="semua">Semua Kategori</option>' +
            ada.map((k) => `<option value="${esc(k)}">${esc(LABEL_KATEGORI[k] || k)}</option>`).join('');
        pilih.value = ada.includes(dipilih) ? dipilih : 'semua';
    };

    const ringkasan = () => {
        const a = aktif();
        const belum = a.filter((n) => !n.dibaca).length;
        if (angka.total) angka.total.textContent = a.length;
        if (angka.belum) angka.belum.textContent = belum;
        if (angka.sudah) angka.sudah.textContent = a.length - belum;
        if (tombolSemua) {
            tombolSemua.disabled = belum === 0;
            tombolSemua.textContent = belum === 0 ? 'Semua sudah dibaca' : 'Tandai semua sudah dibaca';
        }
    };

    const kosong = () => ({
        semua: 'Tidak ada notifikasi aktif.',
        belum: 'Tidak ada notifikasi yang belum dibaca.',
        sudah: 'Belum ada notifikasi yang ditandai sudah dibaca.',
        riwayat: 'Belum ada riwayat notifikasi.',
    }[status]);

    const kartu = (n) => {
        const selesai = !n.aktif;
        const waktu = `<span class="notification-time" title="Pertama kali terdeteksi">${esc(labelWaktu(n.waktu))}</span>`;
        const tutup = selesai
            ? `<span class="notification-time notification-time-selesai">Selesai: ${esc(waktuMutlak(n.selesai))}</span>`
            : '';
        const aksiBaca = selesai
            ? '<span class="notification-read-label">Sudah selesai</span>'
            : (n.dibaca
                ? '<span class="notification-read-label">Sudah dibaca</span>'
                : '<button type="button" class="notification-read-btn" data-nf-tandai>Tandai dibaca</button>');

        return `
            <div class="notification-card${n.aktif && !n.dibaca ? ' unread' : ''}${selesai ? ' resolved' : ''}" data-id="${esc(n.id)}">
                <div class="notification-card-icon ${esc(n.kelas)}">
                    <span class="material-symbols-outlined">${esc(n.ikon)}</span>
                </div>
                <div class="notification-card-content">
                    <div class="notification-card-title">
                        <h3>${esc(n.judul)}</h3>
                        ${n.aktif && !n.dibaca ? '<span class="new-label">Baru</span>' : ''}
                    </div>
                    <p>${esc(n.pesan)}</p>
                    ${waktu}${tutup}
                </div>
                <div class="notification-card-actions">
                    <a href="${esc(n.tautan)}" class="notification-action" data-nf-buka>${esc(n.aksi)}</a>
                    ${aksiBaca}
                </div>
            </div>`;
    };

    const gambar = () => {
        const kategori = pilih.value;
        let tampil;

        if (status === 'riwayat') {
            tampil = items.slice(); // sudah kronologis dari server
        } else {
            tampil = aktif().filter((n) =>
                status === 'semua' || (status === 'belum' ? !n.dibaca : n.dibaca)).sort(urutAktif);
        }
        tampil = tampil.filter((n) => kategori === 'semua' || n.kategori === kategori);

        ringkasan();

        daftar.innerHTML = tampil.length
            ? tampil.map(kartu).join('')
            : `<p class="notification-empty">${items.length ? kosong() : 'Belum ada notifikasi.'}</p>`;
    };

    const muat = async () => {
        try {
            const j = await ambil(peran, { riwayat: true });
            items = j.data;
            isiKategori();
            gambar();
        } catch (err) {
            daftar.innerHTML = `<p class="notification-empty">${esc(err.message || 'Gagal memuat notifikasi.')}</p>`;
        }
    };

    daftar.addEventListener('click', async (e) => {
        const k = e.target.closest('.notification-card');
        if (!k) return;
        const id = Number(k.dataset.id);

        if (e.target.closest('[data-nf-tandai]')) {
            try {
                await tandai(peran, { id });
                items.forEach((n) => { if (n.id === id) n.dibaca = true; });
                gambar();
                beritahu();
            } catch (err) { alert(err.message); }
        } else if (e.target.closest('[data-nf-buka]')) {
            tandai(peran, { id }, { keepalive: true }).catch(() => {});
        }
    });

    tab.forEach((t) => t.addEventListener('click', () => {
        tab.forEach((x) => x.classList.remove('active'));
        t.classList.add('active');
        status = t.dataset.nfTab;
        gambar();
    }));
    pilih.addEventListener('change', gambar);

    tombolSemua?.addEventListener('click', async () => {
        try {
            await tandai(peran, { semua: true });
            items.forEach((n) => { if (n.aktif) n.dibaca = true; });
            gambar();
            beritahu();
        } catch (err) { alert(err.message); }
    });

    window.addEventListener('nf:berubah', muat);
    muat();
    setInterval(muat, SEGARKAN_MS);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-nf-bell]').forEach(mulaiLonceng);
    document.querySelectorAll('[data-nf-page]').forEach(mulaiHalaman);
});
