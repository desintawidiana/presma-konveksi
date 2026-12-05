// Halaman Inventaris & Aset Owner: data dari /api/owner/inventaris.
document.addEventListener('DOMContentLoaded', function () {
    const $ = id => document.getElementById(id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const api = async (url, opt = {}) => {
        const r = await fetch(url, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            ...opt
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) {
            const first = j.errors ? Object.values(j.errors)[0]?.[0] : null;
            throw new Error(first || j.message || `Permintaan gagal (${r.status})`);
        }
        return j;
    };

    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[c]);
    const num = v => Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const rupiah = v => 'Rp ' + Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const waktu = w => {
        const d = new Date(String(w).replace(' ', 'T'));
        return isNaN(d) ? esc(w) : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    };

    const pesan = (t, ok) => {
        const el = $('inv-msg');
        el.textContent = t;
        el.style.color = ok ? '#27633b' : '#b42318';
    };

    let data = { bahan: [], aset: [], pembelian: [], riwayat: [], ringkasan: {} };
    let items = [];
    let filter = 'all';
    let search = '';
    let editing = null;
    let loading = true;
    let loadError = '';

    // Pemetaan tahap produksi -> bahan yang dipakai di tahap itu.
    // Bahan dicocokkan lewat kata kunci pada kategori + nama bahan. Ubah daftar ini bila ada bahan baru.
    // kata: null berarti semua bahan tampil di tahap tersebut.
    const TAHAP_BAHAN = [
        { nama: 'Semua kategori', kode: 'all' }, { nama: 'Umum / Persediaan', kode: 'UMUM' },
        { nama: 'Cutting', kode: 'CUTTING' }, { nama: 'Jahit', kode: 'JAHIT' },
        { nama: 'Bordir', kode: 'BORDIR' }, { nama: 'Sablon', kode: 'SABLON' },
        { nama: 'Finishing', kode: 'FINISHING' }, { nama: 'Packing', kode: 'PACKING' }
    ];
    let tahapDipilih = 'all';

    const bahanCocokTahap = (b, tahap) => {
        const t = TAHAP_BAHAN.find(x => x.nama === tahap || x.kode === tahap);
        return !t || t.kode === 'all' || String(b.kategori_penggunaan || 'UMUM').toUpperCase() === t.kode;
    };

    const pages = {
        inventory: { page: 1, size: 10 },
        purchase: { page: 1, size: 10 },
        history: { page: 1, size: 10 }
    };

    const badge = (text, color = '') => `<span class="owner-badge ${color}">${esc(text)}</span>`;

    const STATUS_BAHAN = { Habis: 'red', Menipis: 'orange', Aman: 'green' };
    const STATUS_ASET = { BAIK: 'green', PERLU_SERVIS: 'orange', RUSAK: 'red' };
    const STATUS_PEMBELIAN = {
        DIAJUKAN: ['Menunggu', 'orange'],
        DISETUJUI: ['Disetujui', 'blue'],
        DITOLAK: ['Ditolak', 'red'],
        DITERIMA: ['Diterima', 'green']
    };

    function gabung() {
        items = [
            ...data.bahan.map(b => ({
                tipe: 'bahan',
                id: b.id,
                kode: b.kode,
                nama: [b.nama, b.warna].filter(Boolean).join(' '),
                kategori: b.jenis_bahan || 'Bahan Baku',
                jumlah: `${num(b.stok)} ${b.satuan}`,
                minimum: `${num(b.minimum)} ${b.satuan}`,
                lokasi: b.lokasi || '—',
                prioritas: b.penting ? ['Penting', 'red'] : ['Tidak prioritas', ''],
                status: [b.status, STATUS_BAHAN[b.status] || ''],
                perhatian: b.status !== 'Aman',
                raw: b
            })),
            ...data.aset.map(a => ({
                tipe: 'aset',
                id: a.id,
                kode: a.kode,
                nama: a.nama,
                kategori: 'Aset Tetap',
                jumlah: `${num(a.jumlah)} ${a.satuan}`,
                minimum: '—',
                lokasi: a.lokasi || '—',
                prioritas: ['Aset', ''],
                status: [a.kondisi_label, STATUS_ASET[a.kondisi] || ''],
                perhatian: a.kondisi !== 'BAIK',
                raw: a
            }))
        ];
    }

    function paginate(key, rows, render, colspan) {
        const state = pages[key];
        const total = rows.length;
        const max = Math.max(1, Math.ceil(total / state.size));

        state.page = Math.min(Math.max(1, state.page), max);

        const start = (state.page - 1) * state.size;
        const visible = rows.slice(start, start + state.size);

        let kosong = 'Tidak ada data.';
        if (loading) kosong = 'Memuat data...';
        else if (loadError) kosong = 'Gagal memuat data: ' + esc(loadError);

        $(key + '-body').innerHTML = visible.length
            ? visible.map(render).join('')
            : `<tr><td colspan="${colspan}">${kosong}</td></tr>`;

        $(key + '-pagination').innerHTML = `
            <span>
                Menampilkan ${total ? start + 1 : 0}–${Math.min(start + state.size, total)} dari ${total} data
            </span>

            <label>
                Tampilkan
                <select data-page-size="${key}">
                    ${[5, 10, 25, 50].map(n =>
                        `<option value="${n}" ${state.size === n ? 'selected' : ''}>${n}</option>`
                    ).join('')}
                </select>
            </label>

            <span>
                <button type="button" class="owner-btn-light" data-page="${key}" data-dir="-1" ${state.page === 1 ? 'disabled' : ''}>‹</button>
                ${state.page} / ${max}
                <button type="button" class="owner-btn-light" data-page="${key}" data-dir="1" ${state.page === max ? 'disabled' : ''}>›</button>
            </span>`;
    }

    function renderInventory() {
        const filtered = items.filter(item => {
            const cocok = `${item.kode} ${item.nama} ${item.kategori} ${item.raw?.kategori_penggunaan || ""}`.toLowerCase().includes(search);

            const dipilih = filter === 'all'
                || (filter === 'bahan' && item.tipe === 'bahan')
                || (filter === 'aset' && item.tipe === 'aset')
                || (filter === 'low' && item.perhatian);

            // Filter tahap produksi: hanya bahan yang dipakai di tahap itu (aset tidak ikut).
            const sesuaiTahap = tahapDipilih === 'all'
                || (item.tipe === 'bahan' && bahanCocokTahap(item.raw, tahapDipilih));

            return cocok && dipilih && sesuaiTahap;
        });

        const hint = $('stage-hint');
        if (hint) {
            const t = TAHAP_BAHAN.find(x => x.nama === tahapDipilih);
            hint.hidden = tahapDipilih === 'all';
            hint.textContent = t
                ? `Menampilkan bahan dengan kategori penggunaan ${t.nama} (${filtered.length} bahan).`
                : '';
        }

        paginate('inventory', filtered, item => `
            <tr>
                <td class="owner-code">${esc(item.kode)}</td>
                <td><strong>${esc(item.nama)}</strong></td>
                <td>${esc(item.kategori)}</td>
                <td>${esc(item.tipe === 'bahan' ? (item.raw.kategori_penggunaan || 'UMUM') : '—')}</td>
                <td>${esc(item.jumlah)}</td>
                <td>${esc(item.minimum)}</td>
                <td>${esc(item.lokasi)}</td>
                <td>${badge(item.prioritas[0], item.prioritas[1])}</td>
                <td>${badge(item.status[0], item.status[1])}</td>
                <td>
                    <button type="button" class="owner-btn-light" data-edit="${item.tipe}:${item.id}"
                        title="Edit inventaris" aria-label="Edit ${esc(item.nama)}" style="color:#2563a6">
                        <span class="material-symbols-outlined" style="font-size:18px">edit</span>
                    </button>

                    <button type="button" class="owner-btn-light" data-delete="${item.tipe}:${item.id}"
                        title="Nonaktifkan" aria-label="Nonaktifkan ${esc(item.nama)}" style="color:#a31515">
                        <span class="material-symbols-outlined" style="font-size:18px">delete</span>
                    </button>
                </td>
            </tr>`, 10);

        const r = data.ringkasan;
        $('metric-material').textContent = r.jenis_bahan ?? 0;
        $('metric-assets').textContent = r.aset ?? 0;
        $('metric-low').textContent = r.menipis ?? 0;
        $('metric-value').textContent = rupiah(r.nilai_persediaan);
    }

    function renderPurchases() {
        const menunggu = data.pembelian.filter(p => p.status === 'DIAJUKAN').length;
        $('purchase-count').textContent = menunggu + ' Menunggu';

        paginate('purchase', data.pembelian, p => {
            const [label, warna] = STATUS_PEMBELIAN[p.status] || [p.status, ''];

            return `
            <tr>
                <td class="owner-code">${esc(p.kode)}</td>
                <td><strong>${esc(p.bahan || '-')}</strong></td>
                <td>${esc(p.jumlah || '-')}</td>
                <td>${esc(p.kategori_penggunaan || 'UMUM')}</td>
                <td>${esc(p.supplier || '-')}</td>
                <td>${esc(p.pengaju || '-')}</td>
                <td>${esc(p.keterangan || '—')}</td>
                <td>${badge(label, warna)}</td>
                <td>${p.status === 'DIAJUKAN' ? `
                    <button type="button" class="owner-btn-light" data-approve="${p.id}">Setujui</button>
                    <button type="button" class="owner-btn-light" data-reject="${p.id}">Tolak</button>
                ` : '—'}</td>
            </tr>`;
        }, 9);
    }

    function renderHistory() {
        paginate('history', data.riwayat, h => `
            <tr>
                <td>${waktu(h.waktu)}</td>
                <td>${esc(h.item)}</td>
                <td>${esc(h.aktivitas)}</td>
                <td>${esc(h.sebelum)}</td>
                <td>${esc(h.sesudah)}</td>
                <td>${esc(h.alasan)}</td>
                <td>${esc(h.pengguna)}</td>
            </tr>`, 7);
    }

    function renderAll() {
        gabung();
        renderInventory();
        renderPurchases();
        renderHistory();
    }

    async function muat() {
        try {
            data = await api('/api/owner/inventaris');
            loadError = '';
        } catch (err) {
            loadError = err.message;
        }
        loading = false;
        renderAll();
    }

    // ----- form tambah / edit -----
    const form = $('inventory-form');
    const error = $('inv-error');

    function atur(tipe) {
        document.querySelectorAll('#inventory-form [data-for]').forEach(group => {
            const tampil = group.dataset.for === tipe;
            group.hidden = !tampil;
            group.querySelectorAll('input,select,textarea').forEach(el => { el.disabled = !tampil; });
        });

        if (editing) {
            $('lbl-jumlah').textContent = tipe === 'bahan' ? 'Stok fisik saat ini' : 'Jumlah unit';
            $('lbl-alasan').textContent = 'Alasan perubahan';
        } else {
            $('lbl-jumlah').textContent = tipe === 'bahan' ? 'Stok awal' : 'Jumlah unit';
            $('lbl-alasan').textContent = 'Alasan penambahan';
        }

        if (!editing && tipe === 'aset') $('f-satuan').value = 'unit';
    }

    function openModal(item = null) {
        form.reset();
        error.hidden = true;
        editing = item;

        $('modal-title').textContent = item ? 'Ubah Inventaris' : 'Tambah Inventaris';
        $('f-tipe').disabled = Boolean(item);
        $('f-satuan').disabled = false;
        $('f-tipe').value = item ? item.tipe : 'bahan';

        atur(item ? item.tipe : 'bahan');

        if (item) {
            const r = item.raw;
            $('f-nama').value = r.nama;
            $('f-lokasi').value = r.lokasi || '';

            if (item.tipe === 'bahan') {
                $('f-warna').value = r.warna || '';
                $('f-jenis').value = r.jenis_bahan || '';
                $('f-kategori-penggunaan').value = r.kategori_penggunaan || 'UMUM';
                $('f-satuan').value = r.satuan;
                $('f-satuan').disabled = true; // satuan tidak diubah agar riwayat stok tetap konsisten
                $('f-jumlah').value = r.stok;
                $('f-minimum').value = r.minimum;
                $('f-penting').value = r.penting ? '1' : '0';
            } else {
                $('f-satuan').value = r.satuan;
                $('f-jumlah').value = r.jumlah;
                $('f-kondisi').value = r.kondisi;
            }
        }

        $('inventory-modal').classList.add('is-open', 'open');
    }

    function closeModal() {
        $('inventory-modal').classList.remove('is-open', 'open');
    }

    $('add-inventory').addEventListener('click', () => openModal());
    $('f-tipe').addEventListener('change', () => atur($('f-tipe').value));

    document.querySelectorAll('[data-close-modal]').forEach(el =>
        el.addEventListener('click', closeModal)
    );

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        error.hidden = true;

        const tipe = editing ? editing.tipe : $('f-tipe').value;
        const f = Object.fromEntries(new FormData(form));
        const tombol = $('inv-submit');
        let url, method, body;

        if (tipe === 'bahan') {
            const dasar = {
                nama: f.nama.trim(),
                jenis_bahan: (f.jenis_bahan || '').trim() || null,
                kategori_penggunaan: f.kategori_penggunaan || 'UMUM',
                warna: (f.warna || '').trim(),
                stok_minimum: Number(f.stok_minimum),
                lokasi: (f.lokasi || '').trim(),
                penting: f.penting === '1',
                alasan: f.alasan.trim()
            };

            if (editing) {
                url = `/api/owner/inventaris/bahan/${editing.id}`;
                method = 'PUT';
                body = { ...dasar, stok_fisik: Number(f.jumlah) };
            } else {
                url = '/api/owner/inventaris/bahan';
                method = 'POST';
                body = { ...dasar, satuan: f.satuan, stok_awal: Number(f.jumlah) };
            }
        } else {
            body = {
                nama: f.nama.trim(),
                jumlah: Number(f.jumlah),
                satuan: f.satuan,
                lokasi: (f.lokasi || '').trim(),
                kondisi: f.kondisi,
                alasan: f.alasan.trim()
            };
            url = editing ? `/api/owner/inventaris/aset/${editing.id}` : '/api/owner/inventaris/aset';
            method = editing ? 'PUT' : 'POST';
        }

        tombol.disabled = true;
        try {
            const j = await api(url, { method, body: JSON.stringify(body) });
            closeModal();
            await muat();
            pesan(j.message || 'Tersimpan.', true);
        } catch (err) {
            error.textContent = err.message;
            error.hidden = false;
        } finally {
            tombol.disabled = false;
        }
    });

    // ----- pencarian, filter, riwayat -----
    $('owner-search').addEventListener('input', e => {
        search = e.target.value.toLowerCase();
        pages.inventory.page = 1;
        renderInventory();
    });

    // Filter inventaris berdasarkan kategori penggunaan bahan.
    const stageSelect = $('stage-filter');
    if (stageSelect) {
        stageSelect.innerHTML = '<option value="all">Semua tahap</option>'
            + TAHAP_BAHAN.map(t => `<option value="${esc(t.nama)}">${esc(t.nama)}</option>`).join('');
        stageSelect.addEventListener('change', () => {
            tahapDipilih = stageSelect.value;
            pages.inventory.page = 1;
            renderInventory();
        });
    }

    document.querySelectorAll('[data-filter]').forEach(btn => {
        btn.addEventListener('click', () => {
            filter = btn.dataset.filter;

            document.querySelectorAll('[data-filter]').forEach(b =>
                b.classList.toggle('active', b === btn)
            );

            pages.inventory.page = 1;
            renderInventory();
        });
    });

    $('toggle-history').addEventListener('click', function () {
        const content = $('history-content');

        content.hidden = !content.hidden;

        this.textContent = content.hidden ? 'Tampilkan Riwayat' : 'Sembunyikan Riwayat';
        this.setAttribute('aria-expanded', String(!content.hidden));
    });

    document.addEventListener('change', e => {
        const key = e.target.dataset.pageSize;
        if (!key) return;

        pages[key].size = Number(e.target.value);
        pages[key].page = 1;

        renderAll();
    });

    document.addEventListener('click', async e => {
        const btn = e.target.closest('button');
        if (!btn) return;

        if (btn.dataset.page) {
            pages[btn.dataset.page].page += Number(btn.dataset.dir);
            renderAll();
            return;
        }

        const cari = ref => {
            const [tipe, id] = ref.split(':');
            return items.find(i => i.tipe === tipe && String(i.id) === id);
        };

        if (btn.dataset.edit) {
            const item = cari(btn.dataset.edit);
            if (item) openModal(item);
            return;
        }

        if (btn.dataset.delete) {
            const item = cari(btn.dataset.delete);
            if (!item) return;

            const alasan = prompt(
                item.tipe === 'bahan'
                    ? `Nonaktifkan "${item.nama}"? Stok harus 0 lebih dulu. Riwayatnya tetap tersimpan.\n\nMasukkan alasan:`
                    : `Nonaktifkan "${item.nama}"?\n\nMasukkan alasan:`
            );
            if (!alasan || !alasan.trim()) return;

            try {
                const j = await api(`/api/owner/inventaris/${item.tipe}/${item.id}`, {
                    method: 'DELETE',
                    body: JSON.stringify({ alasan: alasan.trim() })
                });
                await muat();
                pesan(j.message || 'Dinonaktifkan.', true);
            } catch (err) {
                pesan(err.message, false);
            }
            return;
        }

        const aksiBeli = btn.dataset.approve ? 'setujui' : btn.dataset.reject ? 'tolak' : null;
        if (aksiBeli) {
            const id = btn.dataset.approve || btn.dataset.reject;

            if (aksiBeli === 'tolak' && !confirm('Tolak pengajuan ini? Keputusan penolakan bersifat final.')) return;

            btn.disabled = true;
            try {
                const j = await api(`/api/pembelian/${id}/${aksiBeli}`, { method: 'POST' });
                await muat();
                pesan(j.message || 'Tersimpan.', true);
            } catch (err) {
                pesan(err.message, false);
                btn.disabled = false;
            }
        }
    });

    renderAll();
    muat();
});
