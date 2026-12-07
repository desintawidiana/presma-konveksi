import { api, esc, tanggal, toast } from './api.js';

// Halaman Work Order (CS).
//   Daftar WO      : GET    /api/work-order
//   Order siap WO  : GET    /api/work-order-siap   (sudah ada invoice + DP, belum ada WO)
//   Buat WO        : POST   /api/pesanan/{id}/work-order   (file atau tautan)
//   Teruskan       : POST   /api/work-order/{id}/teruskan
//   Hapus          : DELETE /api/work-order/{id}           (hanya sebelum diteruskan)
// Aturan bisnis (WO butuh invoice + DP, nomor WO) dijaga trigger database.

const STATUS = {
    DIBUAT: { label: 'Siap Diteruskan', css: 'cs-wo-status-ready', ikon: '' },
    DITERUSKAN: { label: 'Diteruskan ke Produksi', css: 'cs-wo-status-sent', ikon: '<span class="material-symbols-outlined">check_circle</span> ' },
};

const badgeStatus = (status) => {
    const s = STATUS[status] || { label: status, css: '', ikon: '' };
    return `<span class="cs-wo-status ${s.css}">${s.ikon}${esc(s.label)}</span>`;
};

// Dropdown filter di desain memakai nilai SIAP_DITERUSKAN; di database statusnya DIBUAT.
const cocokStatus = (w, pilihan) => {
    if (!pilihan) return true;
    if (pilihan === 'SIAP_DITERUSKAN' || pilihan === 'DIBUAT') return w.status_wo === 'DIBUAT';
    return w.status_wo === pilihan;
};

document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('wo-table-body');
    const overlay = document.getElementById('wo-overlay');
    const drawer = document.getElementById('wo-drawer');
    const modal = document.getElementById('wo-modal');
    if (!tbody || !overlay || !drawer || !modal) return;

    const $ = (id) => document.getElementById(id);
    const state = { data: [], siap: [], halaman: 1, ukuranHalaman: 10, aktif: null };

    /* ---------- Drawer & modal ---------- */
const body = document.body;

const perbaruiScroll = () => {
    const terkunci =
        drawer.classList.contains('is-open') ||
        !modal.hidden;

    body.style.overflow = terkunci ? 'hidden' : '';
};

const bukaDrawer = () => {
    overlay.hidden = false;
    drawer.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');

    // Sembunyikan header saat drawer Tambah WO terbuka
    body.classList.add('wo-drawer-open');

    perbaruiScroll();
};

const tutupDrawer = () => {
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    overlay.hidden = true;

    // Tampilkan kembali header
    body.classList.remove('wo-drawer-open');

    perbaruiScroll();
};

const bukaDetail = () => {
    modal.hidden = false;
    perbaruiScroll();
};

const tutupDetail = () => {
    modal.hidden = true;
    state.aktif = null;
    perbaruiScroll();
};

    $('wo-open-upload')?.addEventListener('click', () => { isiPilihanOrder(); bukaDrawer(); });
    ['wo-close-upload', 'wo-cancel-upload'].forEach((id) => $(id)?.addEventListener('click', tutupDrawer));
    overlay.addEventListener('click', tutupDrawer);
    ['wo-modal-close', 'wo-modal-cancel'].forEach((id) => $(id)?.addEventListener('click', tutupDetail));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { tutupDrawer(); tutupDetail(); } });

    const zonaFile = $('wo-file-zone');
    const zonaTautan = $('wo-link-zone');
    document.querySelectorAll('input[name="wo-source"]').forEach((radio) => radio.addEventListener('change', () => {
        const pakaiFile = document.querySelector('input[name="wo-source"]:checked')?.value === 'file';
        zonaFile.hidden = !pakaiFile;
        zonaTautan.hidden = pakaiFile;
        if ($('wo-file')) $('wo-file').required = pakaiFile;
        if ($('wo-file-url')) $('wo-file-url').required = !pakaiFile;
    }));

    // Tahap "periksa WO" di desain hanya dummy; database langsung DIBUAT -> DITERUSKAN.
    if ($('wo-modal-approve')) $('wo-modal-approve').hidden = true;

    /* ---------- Data ---------- */
    const kunciCari = (w) => [w.nomor_wo, w.kode_order, w.customer, w.instansi, w.desainer, w.jenis_produk].join(' ').toLowerCase();

    async function muat() {
        if (!state.data.length) {
            tbody.innerHTML = '<tr class="cs-wo-empty-row"><td colspan="9" class="cs-wo-empty">Memuat Work Order...</td></tr>';
        }
        try {
            const [daftar, siap] = await Promise.all([api('/work-order'), api('/work-order-siap')]);
            state.data = daftar.data || [];
            state.siap = siap.data || [];
            render();
        } catch (err) {
            tbody.innerHTML = `<tr class="cs-wo-empty-row"><td colspan="9" class="cs-wo-empty">${esc(err.message || 'Gagal memuat Work Order.')}</td></tr>`;
        }
    }

    function isiPilihanOrder() {
        const pilih = $('wo-order');
        pilih.innerHTML = state.siap.length
            ? '<option value="">Pilih pesanan</option>' + state.siap.map((o) =>
                `<option value="${esc(o.pesanan_id)}">${esc(o.kode_order)} — ${esc(o.customer)}${o.instansi ? ' (' + esc(o.instansi) + ')' : ''}</option>`).join('')
            : '<option value="">Tidak ada pesanan yang siap dibuatkan WO</option>';
    }

    /* ---------- Tampilan tabel ---------- */
    function baris(w) {
        const berkas = w.berkas_url
            ? `<a class="cs-wo-file-link" href="${esc(w.berkas_url)}" target="_blank" rel="noopener"><span class="material-symbols-outlined">${w.berkas_jenis === 'TAUTAN' ? 'link' : 'attach_file'}</span>${w.berkas_jenis === 'TAUTAN' ? 'Buka tautan' : 'Buka berkas'}</a>`
            : '<span class="cs-wo-file-link is-unavailable" aria-disabled="true">Belum ada berkas</span>';
        const bisaDiubah = w.status_wo === 'DIBUAT';

        return `<tr data-id="${esc(w.id)}">
            <td><strong class="cs-wo-number">${esc(w.nomor_wo)}</strong></td>
            <td><strong>${esc(w.kode_order)}</strong></td>
            <td><strong>${esc(w.customer)}</strong><small>${esc(w.instansi || '-')}</small></td>
            <td>${esc(w.jenis_produk)}</td>
            <td>${esc(w.desainer || 'Belum diisi')}</td>
            <td>${badgeStatus(w.status_wo)}</td>
            <td>${berkas}</td>
            <td class="cs-wo-note-cell">${esc(w.catatan_produksi || '-')}</td>
            <td><div class="cs-wo-actions">
                <button type="button" class="cs-wo-review" data-wo-detail="${esc(w.id)}">Detail</button>
                ${bisaDiubah ? `<button type="button" class="cs-wo-forward" data-wo-forward="${esc(w.id)}">Teruskan</button>
                <button type="button" class="cs-wo-delete" data-wo-delete="${esc(w.id)}" aria-label="Hapus ${esc(w.nomor_wo)}" title="Hapus"><span class="material-symbols-outlined">delete</span></button>` : ''}
            </div></td>
        </tr>`;
    }

    function ringkasan() {
        const isi = (id, nilai) => { const el = $(id); if (el) el.textContent = nilai; };
        isi('wo-count-total', state.data.length);
        isi('wo-count-pending', state.siap.length);
        isi('wo-count-review', state.siap.length); // id kartu di desain; = order yang menunggu dibuatkan WO
        isi('wo-count-ready', state.data.filter((w) => w.status_wo === 'DIBUAT').length);
        isi('wo-count-sent', state.data.filter((w) => w.status_wo === 'DITERUSKAN').length);
    }

    function render() {
        ringkasan();
        const kata = ($('wo-search')?.value || '').trim().toLowerCase();
        const status = $('wo-filter')?.value || '';
        const cocok = state.data.filter((w) => (!kata || kunciCari(w).includes(kata)) && cocokStatus(w, status));

        const halaman = Math.max(1, Math.ceil(cocok.length / state.ukuranHalaman));
        state.halaman = Math.min(state.halaman, halaman);
        const awal = (state.halaman - 1) * state.ukuranHalaman;

        tbody.innerHTML = cocok.length
            ? cocok.slice(awal, awal + state.ukuranHalaman).map(baris).join('')
            : `<tr class="cs-wo-empty-row"><td colspan="9" class="cs-wo-empty">${state.data.length ? 'Data Work Order tidak ditemukan.' : 'Belum ada Work Order.'}</td></tr>`;

        if ($('wo-page-info')) {
            $('wo-page-info').textContent = cocok.length
                ? `Menampilkan ${awal + 1}–${Math.min(awal + state.ukuranHalaman, cocok.length)} dari ${cocok.length} data`
                : 'Tidak ada data untuk ditampilkan';
        }
        if ($('wo-page-current')) $('wo-page-current').textContent = `${state.halaman} / ${halaman}`;
        if ($('wo-prev-page')) $('wo-prev-page').disabled = state.halaman <= 1;
        if ($('wo-next-page')) $('wo-next-page').disabled = state.halaman >= halaman;
    }

    $('wo-search')?.addEventListener('input', () => { state.halaman = 1; render(); });
    $('wo-filter')?.addEventListener('change', () => { state.halaman = 1; render(); });
    $('wo-page-size')?.addEventListener('change', (e) => { state.ukuranHalaman = Number(e.target.value) || 10; state.halaman = 1; render(); });
    $('wo-prev-page')?.addEventListener('click', () => { if (state.halaman > 1) { state.halaman--; render(); } });
    $('wo-next-page')?.addEventListener('click', () => { state.halaman++; render(); });

    /* ---------- Detail ---------- */
    function tampilkanDetail(w) {
        state.aktif = w;
        const item = (label, isi, penuh = false) =>
            `<div class="cs-wo-detail-item"${penuh ? ' style="grid-column:1/-1"' : ''}><small>${label}</small>${isi}</div>`;
        $('wo-modal-content').innerHTML = `<div class="cs-wo-detail-content">
            ${item('Nomor WO', `<strong>${esc(w.nomor_wo)}</strong>`)}
            ${item('ID Order', `<strong>${esc(w.kode_order)}</strong>`)}
            ${item('Pemesan', `<strong>${esc(w.customer)}</strong>`)}
            ${item('Instansi', `<strong>${esc(w.instansi || '-')}</strong>`)}
            ${item('Jenis Produk', `<strong>${esc(w.jenis_produk)} · ${esc(w.jumlah)} pcs</strong>`)}
            ${item('Nama Desainer', `<strong>${esc(w.desainer || 'Belum diisi')}</strong>`)}
            ${item('Status WO', badgeStatus(w.status_wo))}
            ${item('Tahap produksi', `<strong>${esc(w.tahap_saat_ini || '-')}</strong>`)}
            ${item('Tanggal WO', `<strong>${esc(tanggal(w.tanggal_wo))}</strong>`)}
            ${item('Deadline', `<strong>${esc(tanggal(w.deadline))}</strong>`)}
            ${item('Berkas Work Order', w.berkas_url
                ? `<a href="${esc(w.berkas_url)}" target="_blank" rel="noopener">${w.berkas_jenis === 'TAUTAN' ? 'Buka tautan' : 'Buka berkas'} ↗</a>`
                : '<strong>Belum ada berkas</strong>')}
            ${item('Dibuat oleh', `<strong>${esc(w.dibuat_oleh || '-')}</strong>`)}
            ${item('Catatan produksi', `<strong>${esc(w.catatan_produksi || '-')}</strong>`, true)}
        </div>`;
        $('wo-modal-forward').hidden = w.status_wo !== 'DIBUAT';
        bukaDetail();
    }

    /* ---------- Aksi ---------- */
    async function teruskan(w) {
        if (!window.confirm(`Teruskan ${w.nomor_wo} ke Tim Produksi?`)) return;
        try {
            await api(`/work-order/${w.id}/teruskan`, { method: 'POST' });
            tutupDetail();
            toast(`${w.nomor_wo} diteruskan ke Tim Produksi.`);
            await muat();
        } catch (err) { toast(err.message, false); }
    }

    async function hapus(w) {
        if (!window.confirm(`Hapus ${w.nomor_wo}? Tindakan ini tidak bisa dibatalkan.`)) return;
        try {
            await api(`/work-order/${w.id}`, { method: 'DELETE' });
            toast(`${w.nomor_wo} dihapus.`);
            await muat();
        } catch (err) { toast(err.message, false); }
    }

    tbody.addEventListener('click', (e) => {
        const cari = (selector, atribut) => {
            const el = e.target.closest(selector);
            return el ? state.data.find((w) => String(w.id) === el.dataset[atribut]) : null;
        };
        const detail = cari('[data-wo-detail]', 'woDetail');
        const lanjut = cari('[data-wo-forward]', 'woForward');
        const buang = cari('[data-wo-delete]', 'woDelete');
        if (detail) tampilkanDetail(detail);
        else if (lanjut) teruskan(lanjut);
        else if (buang) hapus(buang);
    });

    $('wo-modal-forward')?.addEventListener('click', () => { if (state.aktif) teruskan(state.aktif); });

    /* ---------- Buat WO ---------- */
    $('wo-upload-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const pesananId = $('wo-order').value;
        const sumber = document.querySelector('input[name="wo-source"]:checked')?.value;
        const berkas = $('wo-file').files[0];
        const tautan = $('wo-file-url').value.trim();

        if (!pesananId) return toast('Pilih pesanan terlebih dahulu.', false);
        if (sumber === 'file' && !berkas) return toast('Pilih berkas Work Order terlebih dahulu.', false);
        if (sumber === 'link' && !/^https?:\/\//i.test(tautan)) return toast('Masukkan tautan yang valid (diawali http:// atau https://).', false);
        if (berkas && berkas.size > 20 * 1024 * 1024) return toast('Ukuran berkas maksimal 5 MB.', false);

        const data = new FormData();
        data.append('desainer', $('wo-designer').value.trim());
        data.append('catatan_produksi', $('wo-notes').value.trim());
        if (sumber === 'file') data.append('berkas', berkas);
        else data.append('tautan_berkas', tautan);

        const tombol = form.querySelector('[type="submit"]');
        tombol.disabled = true;
        try {
            const hasil = await api(`/pesanan/${pesananId}/work-order`, { method: 'POST', body: data });
            form.reset();
            zonaFile.hidden = false;
            zonaTautan.hidden = true;
            tutupDrawer();
            toast(`${hasil.data?.nomor_wo || 'Work Order'} berhasil dibuat.`);
            await muat();
        } catch (err) {
            toast(err.message, false);
        } finally {
            tombol.disabled = false;
        }
    });

    muat();
});
