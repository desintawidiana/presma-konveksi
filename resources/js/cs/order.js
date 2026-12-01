// Halaman Order CS — terhubung ke database lewat API (/api/pesanan).
import {
    api, esc, rupiah, tanggal, normalisasiWa, toast,
    GAYA_ALUR, badge, statusBayar, LABEL_BAYAR, GAYA_BAYAR,
} from './api.js';

const startCSOrder = () => {
    const page = document.querySelector('.cs-order-page');
    if (!page || !page.querySelector('#csOrderTable')) return;

    const tbody = page.querySelector('#csOrderTable tbody');
    const search = page.querySelector('#csOrderSearch');
    const filterBayar = page.querySelector('[data-cs-filter="payment"]');
    const filterKategori = page.querySelector('[data-cs-filter="category"]');
    const summary = page.querySelector('[data-cs-summary]');
    const detailUrl = page.dataset.detailUrl || '/cs/order/detail';

    let semuaOrder = [];
    let tabAktif = 'all';
    let orderPage = 1;
    let orderPageSize = 10;
    let orderFooter = null;
    let saya = null; // pengguna yang sedang login (untuk aturan pemegang order)

    // ----- pemetaan alur kerja -> tab, kategori, tombol aksi -------------------
    const TAB_ALUR = {
        verification: 'verification', payment: 'verification', wo: 'verification',
        tracking: 'production', settlement: 'production',
        ready: 'ready',
    };
    const AKSI = {
        verification: 'Verifikasi', payment: 'Pembayaran', wo: 'Work Order',
        tracking: 'Pantau', settlement: 'Pelunasan', ready: 'Serah Terima',
    };
    const kategori = (jenis) => {
        const j = String(jenis || '').toLowerCase();
        if (j.includes('korsa')) return 'korsa';
        if (j.includes('jaket') || j.includes('vest')) return 'jaket';
        if (j.includes('kaos') || j.includes('polo')) return 'kaos';
        return 'other';
    };
    const SUMBER_ORDER = { FORM_CUSTOMER: 'Form Customer', CS: 'Dibuat CS' };

    // ----- pemegang order: CS yang pertama memverifikasi order -----------------
    const adalahOwner = () => String(saya?.peran || '').split(',').includes('OWNER');
    // Order milik saya (atau belum ada pemegangnya) boleh diubah; milik CS lain hanya dilihat.
    const milikSaya = (o) => {
        if (adalahOwner()) return true;
        if (o.ditangani_oleh === null || o.ditangani_oleh === undefined) return o.status_order !== 'DIKONFIRMASI';
        return Number(o.ditangani_oleh) === Number(saya?.id);
    };
    const labelPemegang = (o) => o.ditangani_oleh_nama
        ? 'Ditangani: ' + o.ditangani_oleh_nama
        : (o.status_order === 'BARU' ? 'Belum diverifikasi' : '');

    const linkDetail = (id, aksi) =>
        detailUrl + '?id=' + encodeURIComponent(id) + (aksi ? '&action=next' : '');

    // ----- render tabel --------------------------------------------------------
    const barisPesan = (teks, kelas = 'text-secondary') =>
        `<tr><td colspan="9" class="py-10 px-4 text-center ${kelas}">${teks}</td></tr>`;

    const barisHtml = (o) => {
        const bayar = statusBayar(o);
        const aksi = AKSI[o.alur];
        const btn = 'inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg border border-[#D9DADB] font-semibold text-[12px] whitespace-nowrap hover:bg-[#f3f4f4]';
        const btnUtama = btn + ' bg-[#830909] text-white border-[#830909] hover:bg-[#6b0707]';
        return `
        <tr class="hover:bg-surface-container-low transition-colors cursor-pointer" data-order-row="true" data-id="${esc(o.no)}">
            <td class="py-3.5 px-4 font-semibold text-primary">${esc(o.kode_order)}</td>
            <td class="py-3.5 px-4">${esc(tanggal(o.dibuat_pada))}
                <span class="block text-[11px] text-secondary">Deadline: ${o.deadline ? esc(tanggal(o.deadline)) : 'Belum ditentukan'}</span></td>
            <td class="py-3.5 px-4"><span class="font-semibold">${esc(o.customer)}</span>
                <span class="block text-secondary text-[12px]">${esc(o.instansi || '—')}</span></td>
            <td class="py-3.5 px-4">${esc(o.jenis_order)}
                <small class="block text-secondary">${Number(o.jumlah) || 0} pcs</small></td>
            <td class="py-3.5 px-4">${esc(SUMBER_ORDER[o.dibuat_dari] || o.dibuat_dari)}</td>
            <td class="py-3.5 px-4">${badge(o.alur_label, GAYA_ALUR[o.alur] || GAYA_ALUR.verification)}
                <small class="block text-secondary mt-1">Tahap: ${esc(o.tahap_saat_ini)}</small>
                <small class="block mt-1" style="${milikSaya(o) ? 'color:#59413e' : 'color:#9a3412;font-weight:600'}">${esc(labelPemegang(o))}</small></td>
            <td class="py-3.5 px-4">${badge(LABEL_BAYAR[bayar], GAYA_BAYAR[bayar])}</td>
            <td class="py-3.5 px-4 text-right font-semibold">${esc(rupiah(o.total_pembayaran))}</td>
            <td class="py-3.5 px-4 text-center"><div class="flex items-center justify-center gap-1.5 flex-wrap">
                <a href="${linkDetail(o.no)}" class="${btn}" data-cs-action="detail">Detail</a>
                ${aksi && milikSaya(o) ? `<a href="${linkDetail(o.no, true)}" class="${btnUtama}" data-cs-action="next">${esc(aksi)}</a>` : ''}
                ${aksi && !milikSaya(o) ? `<span class="${btn}" style="opacity:.6;cursor:not-allowed" title="${esc('Order ini ditangani ' + (o.ditangani_oleh_nama || 'CS lain'))}">Hanya lihat</span>` : ''}
                ${adalahOwner() && o.status_order === 'DIKONFIRMASI' ? `<button type="button" class="${btn}" data-cs-action="pindah" data-id="${esc(o.no)}">Pindahkan</button>` : ''}
            </div></td>
        </tr>`;
    };

    const terfilter = () => {
        const q = (search?.value || '').toLocaleLowerCase('id-ID').trim();
        return semuaOrder.filter((o) => {
            const teks = [o.kode_order, o.customer, o.instansi, o.jenis_order, o.no_whatsapp]
                .join(' ').toLocaleLowerCase('id-ID');
            return (!q || teks.includes(q))
                && (!filterBayar || filterBayar.value === 'all' || statusBayar(o) === filterBayar.value)
                && (!filterKategori || filterKategori.value === 'all' || kategori(o.jenis_order) === filterKategori.value)
                && (tabAktif === 'all' || TAB_ALUR[o.alur] === tabAktif);
        });
    };

    // Kartu ringkasan di atas tabel (dihitung dari data database).
    const isiKpi = () => {
        const kpi = page.querySelectorAll('.cs-order-kpi-number');
        const hariIni = new Date().toLocaleDateString('sv-SE'); // tanggal lokal (YYYY-MM-DD), bukan UTC
        // Satu sumber hitungan untuk kartu DAN tab: jumlah order per tab (TAB_ALUR sama dengan filter tabel).
        const perTab = { all: semuaOrder.length };
        semuaOrder.forEach((o) => { const t = TAB_ALUR[o.alur]; if (t) perTab[t] = (perTab[t] || 0) + 1; });
        const nilai = [perTab.all, perTab.verification || 0, perTab.production || 0, perTab.ready || 0];
        kpi.forEach((el, i) => { el.textContent = nilai[i] ?? 0; });
        page.querySelectorAll('[data-cs-tab]').forEach((b) => {
            const angka = b.querySelector('[data-cs-tab-count]');
            if (angka) angka.textContent = perTab[b.dataset.csTab] || 0;
        });
        const baru = semuaOrder.filter((o) => String(o.dibuat_pada || '').startsWith(hariIni)).length;
        if (kpi[0]?.nextElementSibling) kpi[0].nextElementSibling.textContent = '+' + baru + ' hari ini';
        const periode = kpi[0]?.closest('div.bg-surface-container-lowest')?.querySelector('.border-t span:last-child');
        if (periode) periode.textContent = 'Periode ' + new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
    };

    const render = () => {
        isiKpi();
        const tampil = terfilter();
        const pages = Math.max(1, Math.ceil(tampil.length / orderPageSize));
        orderPage = Math.min(orderPage, pages);
        const start = (orderPage - 1) * orderPageSize;
        const end = Math.min(start + orderPageSize, tampil.length);
        const pageData = tampil.slice(start, end);
        tbody.innerHTML = pageData.length
            ? pageData.map(barisHtml).join('')
            : barisPesan(semuaOrder.length ? 'Tidak ada order yang cocok dengan filter.' : 'Belum ada order. Klik “Tambah Order Baru”.');
        if (summary) summary.textContent = `Menampilkan ${tampil.length ? start + 1 : 0}–${end} dari ${tampil.length} data`;
        if (orderFooter) {
            orderFooter.innerHTML = `<div class="presma-pagination-info"><span>${tampil.length ? `Menampilkan ${start + 1}–${end} dari ${tampil.length} data` : 'Tidak ada data untuk ditampilkan'}</span><label>Tampilkan <select data-order-page-size><option value="10" ${orderPageSize === 10 ? 'selected' : ''}>10</option><option value="20" ${orderPageSize === 20 ? 'selected' : ''}>20</option></select></label></div><div class="presma-page-actions"><button type="button" data-order-prev ${orderPage <= 1 ? 'disabled' : ''}>‹</button><span class="presma-page-current">${orderPage} / ${pages}</span><button type="button" data-order-next ${orderPage >= pages ? 'disabled' : ''}>›</button></div>`;
            orderFooter.querySelector('[data-order-page-size]')?.addEventListener('change', e => { orderPageSize = Number(e.target.value) || 10; orderPage = 1; render(); });
            orderFooter.querySelector('[data-order-prev]')?.addEventListener('click', () => { if (orderPage > 1) { orderPage--; render(); } });
            orderFooter.querySelector('[data-order-next]')?.addEventListener('click', () => { if (orderPage < pages) { orderPage++; render(); } });
        }
    };

    const muatData = async () => {
        tbody.innerHTML = barisPesan('Memuat data order…');
        try {
            const [daftar, pengguna] = await Promise.all([api('/pesanan'), api('/user')]);
            saya = pengguna;
            semuaOrder = daftar.data;
            render();
        } catch (e) {
            tbody.innerHTML = barisPesan(`${esc(e.message)} <button type="button" id="csOrderRetry" class="underline font-semibold">Coba lagi</button>`, 'text-error');
            tbody.querySelector('#csOrderRetry')?.addEventListener('click', muatData);
        }
    };

    // ----- Owner: pindahkan order ke CS lain -------------------------------------
    const bukaPindah = async (o) => {
        let daftar;
        try { daftar = (await api('/owner/cs')).data; } catch (e) { toast(e.message, false); return; }
        const lain = daftar.filter((c) => Number(c.id) !== Number(o.ditangani_oleh));
        if (!lain.length) { toast('Tidak ada CS aktif lain sebagai tujuan.', false); return; }
        const overlay = document.createElement('div');
        overlay.style.cssText = 'position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;padding:16px';
        overlay.innerHTML = `
            <div role="dialog" aria-modal="true" style="background:#fff;border-radius:14px;padding:20px;max-width:420px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,.25)">
                <h3 style="font-weight:700;font-size:16px;margin:0 0 4px">Pindahkan Order ${esc(o.kode_order)}</h3>
                <p style="font-size:12px;color:#59413e;margin:0 0 12px">Saat ini ditangani: ${esc(o.ditangani_oleh_nama || '-')}. Setelah dipindahkan, hanya CS tujuan dan Owner yang bisa mengubah order ini.</p>
                <label style="font-size:12px;font-weight:600">CS tujuan
                    <select id="pindahCs" style="display:block;width:100%;margin-top:6px;padding:8px;border:1px solid #D9DADB;border-radius:8px">${lain.map((c) => `<option value="${esc(c.id)}">${esc(c.nama)}</option>`).join('')}</select>
                </label>
                <p id="pindahError" style="font-size:12px;color:#ba1a1a;margin:8px 0 0" hidden></p>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">
                    <button type="button" data-pindah-batal style="padding:8px 14px;border:1px solid #D9DADB;border-radius:8px;font-weight:600">Batal</button>
                    <button type="button" data-pindah-ok style="padding:8px 14px;border-radius:8px;background:#830909;color:#fff;font-weight:600">Pindahkan</button>
                </div>
            </div>`;
        document.body.appendChild(overlay);
        const tutup = () => overlay.remove();
        overlay.addEventListener('click', (e) => { if (e.target === overlay) tutup(); });
        overlay.querySelector('[data-pindah-batal]').addEventListener('click', tutup);
        overlay.querySelector('[data-pindah-ok]').addEventListener('click', async (e) => {
            const tombol = e.currentTarget;
            tombol.disabled = true;
            try {
                const hasil = await api(`/owner/pesanan/${o.no}/pindah`, { method: 'POST', body: { cs_id: Number(overlay.querySelector('#pindahCs').value) } });
                tutup();
                toast(hasil.message);
                await muatData();
            } catch (err) {
                const el = overlay.querySelector('#pindahError');
                el.textContent = err.message;
                el.hidden = false;
                tombol.disabled = false;
            }
        });
    };

    // ----- tab, pencarian, filter ---------------------------------------------
    page.querySelectorAll('[data-cs-tab]').forEach((b) => b.addEventListener('click', () => {
        tabAktif = b.dataset.csTab;
        orderPage = 1;
        page.querySelectorAll('[data-cs-tab]').forEach((x) => x.classList.toggle('cs-tab-active', x === b));
        orderPage = 1;
        render();
    }));
    page.querySelectorAll('[data-cs-tab]').forEach((b) => b.classList.toggle('cs-tab-active', b.dataset.csTab === tabAktif));
    search?.addEventListener('input', () => { orderPage = 1; render(); });
    filterBayar?.addEventListener('change', () => { orderPage = 1; render(); });
    filterKategori?.addEventListener('change', () => { orderPage = 1; render(); });

    // Klik baris = buka detail (tombol/tautan di dalam baris punya tujuannya sendiri).
    tbody.addEventListener('click', (e) => {
        const pindah = e.target.closest('button[data-cs-action="pindah"]');
        if (pindah) {
            const order = semuaOrder.find((x) => String(x.no) === pindah.dataset.id);
            if (order) bukaPindah(order);
            return;
        }
        if (e.target.closest('a, button')) return;
        const row = e.target.closest('tr[data-order-row]');
        if (row) window.location.assign(linkDetail(row.dataset.id));
    });

    // Footer pagination disisipkan tepat setelah pembungkus tabel.
    const tableWrapper = page.querySelector('#csOrderTable')?.closest('.overflow-x-auto');
    if (tableWrapper) {
        const legacyFooter = tableWrapper.nextElementSibling;
        legacyFooter?.querySelectorAll('button').forEach(button => button.hidden = true);
        orderFooter = document.createElement('div');
        orderFooter.className = 'presma-pagination';
        orderFooter.setAttribute('aria-label', 'Navigasi halaman order');
        tableWrapper.insertAdjacentElement('afterend', orderFooter);
    }

    // ----- tambah order: halaman wizard terpisah (/cs/order/baru) ---------------
    // Tautan lama (?new=1) langsung diarahkan ke halaman wizard.
    if (new URLSearchParams(window.location.search).get('new') === '1') {
        window.location.replace(page.dataset.newUrl || '/cs/order/baru');
        return;
    }

    // ----- export CSV (sesuai filter yang sedang tampil) ----------------------
    const aman = (v) => {
        let s = String(v ?? '').replace(/\s+/g, ' ').trim();
        if (/^[=+\-@]/.test(s)) s = "'" + s; // cegah formula injection di Excel
        return '"' + s.replace(/"/g, '""') + '"';
    };
    Array.from(page.querySelectorAll('button')).find((b) => b.textContent.includes('Export Data'))
        ?.addEventListener('click', () => {
            const kepala = ['Kode Order', 'Tanggal Masuk', 'Pelanggan', 'Instansi', 'WhatsApp', 'Produk', 'Jumlah',
                'Deadline', 'Status Alur', 'Tahap Produksi', 'Status Pembayaran', 'Total', 'Dibayar', 'Kekurangan'];
            const baris = terfilter().map((o) => [
                o.kode_order, tanggal(o.dibuat_pada), o.customer, o.instansi, o.no_whatsapp, o.jenis_order, o.jumlah,
                o.deadline || '', o.alur_label, o.tahap_saat_ini, LABEL_BAYAR[statusBayar(o)],
                o.total_pembayaran ?? '', o.total_dibayar ?? '', o.kekurangan ?? '',
            ]);
            const csv = [kepala, ...baris].map((r) => r.map(aman).join(',')).join('\r\n');
            const url = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' }));
            const a = document.createElement('a');
            a.href = url;
            a.download = 'presma-order-' + new Date().toISOString().slice(0, 10) + '.csv';
            a.click();
            URL.revokeObjectURL(url);
        });

    muatData();
};

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startCSOrder);
else startCSOrder();
