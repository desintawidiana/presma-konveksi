
document.addEventListener('DOMContentLoaded', function () {
    const $ = id => document.getElementById(id);

    const initialInventory = [
        {code:'BHN-001',name:'Kain Drill American',category:'Bahan Baku',qty:125,unit:'meter',minimum:40,location:'Rak A1',price:0},
        {code:'BHN-003',name:'Kain Taslan',category:'Bahan Baku',qty:18,unit:'meter',minimum:25,location:'Rak A1',price:0},
        {code:'BHN-005',name:'Resleting YKK 60 cm',category:'Aksesori',qty:12,unit:'pcs',minimum:30,location:'Rak B2',price:0},
        {code:'BHN-008',name:'Plastik Packing',category:'Packing',qty:380,unit:'pcs',minimum:100,location:'Rak C2',price:0},
        {code:'AST-001',name:'Mesin Jahit High Speed',category:'Aset Tetap',qty:4,unit:'unit',minimum:0,location:'Workshop',price:0},
        {code:'AST-004',name:'Mesin Obras',category:'Aset Tetap',qty:2,unit:'unit',minimum:0,location:'Workshop',price:0,status:'Perlu servis'}
    ];

    const initialPurchases = [
        {code:'PB-2026-009',name:'Kain Taslan',qty:'50 meter',supplier:'Supplier A',requester:'Produksi Presma',reason:'Stok di bawah minimum',status:'Menunggu'},
        {code:'PB-2026-010',name:'Resleting YKK 60 cm',qty:'100 pcs',supplier:'Supplier B',requester:'Produksi Presma',reason:'Kebutuhan WO berjalan',status:'Menunggu'}
    ];

    let inventory = [...initialInventory];
    let purchases = [...initialPurchases];
    let history = [];
    let filter = 'all';
    let search = '';
    let editingCode = null;

    const pages = {
        inventory:{page:1,size:10},
        purchase:{page:1,size:10},
        history:{page:1,size:10}
    };

    try {
        const saved = JSON.parse(localStorage.getItem('presma_inventory_v1') || 'null');

        if (saved) {
            inventory = saved.inventory || inventory;
            purchases = saved.purchases || purchases;
            history = saved.history || [];
        }
    } catch (e) {}

    function save() {
        try {
            localStorage.setItem('presma_inventory_v1', JSON.stringify({
                inventory, purchases, history
            }));
        } catch (e) {
            alert('Perubahan tidak dapat disimpan di browser.');
        }
    }

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => ({
            '&':'&amp;',
            '<':'&lt;',
            '>':'&gt;',
            '"':'&quot;',
            "'":'&#39;'
        })[c]);
    }

    function badge(text, color = '') {
        return `<span class="owner-badge ${color}">${esc(text)}</span>`;
    }

    function isAsset(item) {
        return item.category === 'Aset Tetap';
    }

    function isLow(item) {
        return isAsset(item)
            ? item.status === 'Perlu servis'
            : Number(item.qty) <= Number(item.minimum);
    }

    function snapshot(item) {
        if (!item) return '—';

        return `${item.qty} ${item.unit} | Minimum: ${item.minimum} | ${item.location}`;
    }

    function record(item, activity, before, after, reason) {
        history.unshift({
            time:new Date().toLocaleString('id-ID'),
            name:`${item.code} - ${item.name}`,
            activity,
            before,
            after,
            reason,
            user:'Owner'
        });
    }

    function paginate(key, rows, render) {
        const state = pages[key];
        const total = rows.length;
        const max = Math.max(1, Math.ceil(total / state.size));

        state.page = Math.min(Math.max(1, state.page), max);

        const start = (state.page - 1) * state.size;
        const visible = rows.slice(start, start + state.size);

        $(key + '-body').innerHTML = visible.length
            ? visible.map(render).join('')
            : '<tr><td colspan="9">Tidak ada data.</td></tr>';

        $(key + '-pagination').innerHTML = `
            <span>
                Menampilkan ${total ? start + 1 : 0}–${Math.min(start + state.size, total)} dari ${total} data
            </span>

            <label>
                Tampilkan
                <select data-page-size="${key}">
                    ${[5,10,25,50].map(n =>
                        `<option value="${n}" ${state.size === n ? 'selected' : ''}>${n}</option>`
                    ).join('')}
                </select>
            </label>

            <span>
                <button
                    type="button"
                    class="owner-btn-light"
                    data-page="${key}"
                    data-dir="-1"
                    ${state.page === 1 ? 'disabled' : ''}>‹</button>

                ${state.page} / ${max}

                <button
                    type="button"
                    class="owner-btn-light"
                    data-page="${key}"
                    data-dir="1"
                    ${state.page === max ? 'disabled' : ''}>›</button>
            </span>`;
    }

    function renderInventory() {
        const filtered = inventory.filter(item => {
            const matches = `${item.code} ${item.name} ${item.category}`
                .toLowerCase()
                .includes(search);

            const selected = filter === 'all'
                || (filter === 'bahan' && !isAsset(item))
                || (filter === 'aset' && isAsset(item))
                || (filter === 'low' && isLow(item));

            return matches && selected;
        });

        paginate('inventory', filtered, item => `
            <tr>
                <td class="owner-code">${esc(item.code)}</td>
                <td><strong>${esc(item.name)}</strong></td>
                <td>${esc(item.category)}</td>
                <td>${esc(item.qty)} ${esc(item.unit)}</td>
                <td>${isAsset(item) ? '—' : esc(item.minimum) + ' ' + esc(item.unit)}</td>
                <td>${esc(item.location)}</td>
                <td>${badge(
                    isAsset(item) ? 'Aset' : isLow(item) ? 'Penting' : 'Tidak prioritas',
                    isLow(item) && !isAsset(item) ? 'red' : ''
                )}</td>
                <td>${badge(
                    item.status || (isLow(item) ? 'Menipis' : 'Aman'),
                    isLow(item) ? 'orange' : 'green'
                )}</td>
                <td>
                    <button
                        type="button"
                        class="owner-btn-light"
                        data-edit="${esc(item.code)}"
                        title="Edit inventaris"
                        aria-label="Edit ${esc(item.name)}"
                        style="color:#2563a6">
                        <span class="material-symbols-outlined" style="font-size:18px">edit</span>
                    </button>

                    <button
                        type="button"
                        class="owner-btn-light"
                        data-delete="${esc(item.code)}"
                        title="Hapus inventaris"
                        aria-label="Hapus ${esc(item.name)}"
                        style="color:#a31515">
                        <span class="material-symbols-outlined" style="font-size:18px">delete</span>
                    </button>
                </td>
            </tr>`);

        $('metric-material').textContent = inventory.filter(i => !isAsset(i)).length;
        $('metric-assets').textContent = inventory.filter(isAsset).length;
        $('metric-low').textContent = inventory.filter(isLow).length;

        $('metric-value').textContent = 'Rp ' + inventory.reduce(
            (sum, i) => sum + Number(i.qty) * Number(i.price || 0), 0
        ).toLocaleString('id-ID');
    }

    function renderPurchases() {
        $('purchase-count').textContent =
            purchases.filter(p => p.status === 'Menunggu').length + ' Menunggu';

        paginate('purchase', purchases, p => `
            <tr>
                <td class="owner-code">${esc(p.code)}</td>
                <td><strong>${esc(p.name)}</strong></td>
                <td>${esc(p.qty)}</td>
                <td>${esc(p.supplier)}</td>
                <td>${esc(p.requester)}</td>
                <td>${esc(p.reason)}</td>
                <td>${badge(
                    p.status,
                    p.status === 'Menunggu' ? 'orange' :
                    p.status === 'Disetujui' ? 'green' : 'red'
                )}</td>
                <td>${p.status === 'Menunggu' ? `
                    <button type="button" class="owner-btn-light" data-approve="${esc(p.code)}">Setujui</button>
                    <button type="button" class="owner-btn-light" data-reject="${esc(p.code)}">Tolak</button>
                ` : '—'}</td>
            </tr>`);
    }

    function renderHistory() {
        paginate('history', history, h => `
            <tr>
                <td>${esc(h.time)}</td>
                <td>${esc(h.name)}</td>
                <td>${esc(h.activity)}</td>
                <td>${esc(h.before)}</td>
                <td>${esc(h.after)}</td>
                <td>${esc(h.reason)}</td>
                <td>${esc(h.user)}</td>
            </tr>`);
    }

    function renderAll() {
        renderInventory();
        renderPurchases();
        renderHistory();
    }

    function openModal(item = null) {
        const form = $('inventory-form');

        form.reset();
        editingCode = item ? item.code : null;

        $('modal-title').textContent = item
            ? 'Penyesuaian Inventaris'
            : 'Tambah Inventaris';

        if (item) {
            Object.keys(item).forEach(key => {
                if (form.elements[key]) {
                    form.elements[key].value = item[key];
                }
            });
        }

        form.elements.code.readOnly = Boolean(item);
        $('inventory-modal').classList.add('is-open', 'open');
    }

    function closeModal() {
        $('inventory-modal').classList.remove('is-open', 'open');
    }

    $('add-inventory').addEventListener('click', () => openModal());

    document.querySelectorAll('[data-close-modal]').forEach(el =>
        el.addEventListener('click', closeModal)
    );

    $('inventory-form').addEventListener('submit', function (e) {
        e.preventDefault();

        const data = Object.fromEntries(new FormData(this));

        data.code = data.code.trim().toUpperCase();
        data.name = data.name.trim();
        data.qty = Number(data.qty);
        data.minimum = Number(data.minimum);
        data.price = Number(data.price);

        if (!editingCode && inventory.some(i => i.code === data.code)) {
            alert('Kode inventaris sudah digunakan.');
            return;
        }

        const old = inventory.find(i => i.code === editingCode);
        const reason = data.reason;

        delete data.reason;

        if (old) {
            const before = snapshot(old);
            Object.assign(old, data);
            record(old, 'Penyesuaian', before, snapshot(old), reason);
        } else {
            inventory.push(data);
            record(data, 'Penambahan', '—', snapshot(data), reason);
        }

        save();
        closeModal();
        renderAll();
    });

    $('owner-search').addEventListener('input', e => {
        search = e.target.value.toLowerCase();
        pages.inventory.page = 1;
        renderInventory();
    });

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

        this.textContent = content.hidden
            ? 'Tampilkan Riwayat'
            : 'Sembunyikan Riwayat';

        this.setAttribute('aria-expanded', String(!content.hidden));
    });

    document.addEventListener('change', e => {
        const key = e.target.dataset.pageSize;

        if (!key) return;

        pages[key].size = Number(e.target.value);
        pages[key].page = 1;

        renderAll();
    });

    document.addEventListener('click', e => {
        const btn = e.target.closest('button');

        if (!btn) return;

        if (btn.dataset.page) {
            pages[btn.dataset.page].page += Number(btn.dataset.dir);
            renderAll();
        }

        if (btn.dataset.edit) {
            const item = inventory.find(i => i.code === btn.dataset.edit);

            if (item) openModal(item);
        }

        if (btn.dataset.delete) {
            const item = inventory.find(i => i.code === btn.dataset.delete);

            if (!item) return;

            const reason = prompt('Masukkan alasan penghapusan:');

            if (!reason || !reason.trim()) return;

            record(item, 'Penghapusan', snapshot(item), 'Dihapus', reason.trim());

            inventory = inventory.filter(i => i.code !== item.code);

            save();
            renderAll();
        }

        const purchaseCode = btn.dataset.approve || btn.dataset.reject;

        if (purchaseCode) {
            const p = purchases.find(x => x.code === purchaseCode);

            if (!p || p.status !== 'Menunggu') return;

            p.status = btn.dataset.approve ? 'Disetujui' : 'Ditolak';

            save();
            renderPurchases();
        }
    });

    renderAll();
});
