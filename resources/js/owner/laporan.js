(() => {
    const $ = id => document.getElementById(id);

    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[char]);

    const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

    const now = new Date();
    const currentMonth = now.getFullYear() + '-' +
        String(now.getMonth() + 1).padStart(2, '0');

    $('month').value = currentMonth;

    const stages = [
        'Persiapan Bahan',
        'Cutting',
        'Jahit/Bordir/Sablon',
        'Finishing',
        'QC',
        'Packing',
        'Selesai'
    ];

    // DATA DEMO. Nantinya dapat diganti dengan data dari database.
    const orders = [
        {
            id: 'ORD-001',
            wo: 'WO-001',
            date: currentMonth + '-05',
            customer: 'BEM FT UGM',
            product: 'Korsa PDH',
            qty: 350,
            amount: 50175000,
            paid: 25087500,
            cs: 'Rina Handayani',
            status: 'Dalam Produksi',
            stage: 3,
            owners: [
                'Joko Susilo',
                'Bambang Pratama',
                'Joko Susilo',
                'Endang Lestari',
                'Agus Pranata',
                'Endang Lestari',
                'Joko Susilo'
            ]
        },
        {
            id: 'ORD-002',
            wo: 'WO-002',
            date: currentMonth + '-08',
            customer: 'HMM UGM',
            product: 'Rompi Bordir',
            qty: 120,
            amount: 14200000,
            paid: 14200000,
            cs: 'Dimas Aditya',
            stage: 6,
            owners: Array(7).fill('Endang Lestari')
        }
    ];

    const stock = [
        {
            id: 'K-001',
            name: 'Kain Drill',
            qty: 125,
            min: 40,
            price: 35000,
            supplier: 'PT Indo Textile',
            account: 'Bambang Pratama'
        },
        {
            id: 'K-002',
            name: 'Kain Taslan',
            qty: 18,
            min: 25,
            price: 42000,
            supplier: 'Supplier A',
            account: 'Bambang Pratama'
        }
    ];

    const cash = [
        {
            id: 'TRX-001',
            date: currentMonth + '-05',
            category: 'DP Order',
            ref: 'ORD-001',
            in: 25087500,
            out: 0,
            account: 'Rina Handayani'
        },
        {
            id: 'TRX-002',
            date: currentMonth + '-08',
            category: 'Pelunasan',
            ref: 'ORD-002',
            in: 14200000,
            out: 0,
            account: 'Dimas Aditya'
        },
        {
            id: 'TRX-003',
            date: currentMonth + '-09',
            category: 'Pembelian Bahan',
            ref: 'PO-001',
            in: 0,
            out: 7600000,
            account: 'Bambang Pratama'
        }
    ];

    const names = [
        'Order / Penjualan',
        'Produksi',
        'Inventaris',
        'Keuangan'
    ];

    let tab = 0;
    let page = 1;
    let size = 10;
    let rows = [];
    let filtered = [];
    let cols = [];
    let metrics = [];

    function getTabCounts() {
        const selectedMonth = $('month').value;

        return [
            orders.filter(order => order.date.startsWith(selectedMonth)).length,
            orders.filter(order => order.date.startsWith(selectedMonth)).length,
            stock.length,
            cash.filter(item => item.date.startsWith(selectedMonth)).length
        ];
    }

    function renderTabs() {
        const counts = getTabCounts();

        $('tabs').innerHTML = names.map((name, index) => `
    <button
        type="button"
        class="${index === tab ? 'active' : ''}"
        data-tab="${index}"
        role="tab"
        aria-selected="${index === tab}"
    >
        <span>${esc(name)}</span>
    </button>
`).join('');
    }

    function build() {
        const selectedMonth = $('month').value;

        const monthlyOrders = orders.filter(order =>
            order.date.startsWith(selectedMonth)
        );

        const monthlyCash = cash.filter(item =>
            item.date.startsWith(selectedMonth)
        );

        if (tab === 0) {
            cols = [
                'Tanggal', 'Order', 'Pemesan', 'Produk',
                'Pcs', 'CS', 'Omzet', 'Piutang', 'Detail'
            ];

            rows = monthlyOrders.map(order => [
                order.date,
                order.id,
                order.customer,
                order.product,
                order.qty,
                order.cs,
                money(order.amount),
                money(order.amount - order.paid),
                order
            ]);

            metrics = [
                ['Order', monthlyOrders.length],
                ['Omzet', money(monthlyOrders.reduce((sum, order) => sum + order.amount, 0))],
                ['Volume pcs', monthlyOrders.reduce((sum, order) => sum + order.qty, 0)],
                ['Piutang', money(monthlyOrders.reduce((sum, order) => sum + order.amount - order.paid, 0))]
            ];
        }

        if (tab === 1) {
            cols = [
                'Tanggal', 'WO', 'Pemesan', 'Produk',
                'Pcs', 'Tahap', 'PJ Tahap', 'Detail'
            ];

            rows = monthlyOrders.map(order => [
                order.date,
                order.wo,
                order.customer,
                order.product,
                order.qty,
                stages[order.stage],
                order.owners[order.stage],
                order
            ]);

            metrics = [
                ['SPK', monthlyOrders.length],
                ['Volume pcs', monthlyOrders.reduce((sum, order) => sum + order.qty, 0)],
                ['Selesai', monthlyOrders.filter(order => order.stage === 6).length],
                ['Proses', monthlyOrders.filter(order => order.stage < 6).length]
            ];
        }

        if (tab === 2) {
            cols = [
                'SKU', 'Bahan', 'Supplier', 'Stok',
                'Minimum', 'Nilai', 'Status', 'PJ'
            ];

            rows = stock.map(item => [
                item.id,
                item.name,
                item.supplier,
                item.qty,
                item.min,
                money(item.qty * item.price),
                item.qty === 0 ? 'Habis' : item.qty <= item.min ? 'Menipis' : 'Aman',
                item.account
            ]);

            metrics = [
                ['SKU', stock.length],
                ['Nilai stok', money(stock.reduce((sum, item) => sum + item.qty * item.price, 0))],
                ['Menipis', stock.filter(item => item.qty <= item.min && item.qty > 0).length],
                ['Habis', stock.filter(item => item.qty === 0).length]
            ];
        }

        if (tab === 3) {
            cols = [
                'Tanggal', 'Referensi', 'Kategori',
                'Kas Masuk', 'Kas Keluar', 'PJ'
            ];

            rows = monthlyCash.map(item => [
                item.date,
                item.id,
                item.category,
                money(item.in),
                money(item.out),
                item.account
            ]);

            metrics = [
                ['Masuk', money(monthlyCash.reduce((sum, item) => sum + item.in, 0))],
                ['Keluar', money(monthlyCash.reduce((sum, item) => sum + item.out, 0))],
                ['Arus bersih', money(monthlyCash.reduce((sum, item) => sum + item.in - item.out, 0))],
                ['Transaksi', monthlyCash.length]
            ];
        }

        $('metrics').innerHTML = metrics.map(([label, value]) => `
            <article class="owner-card owner-metric">
                <div class="om-top">
                    ${esc(label)}
                    <span class="om-icon">
                        <span class="material-symbols-outlined">analytics</span>
                    </span>
                </div>
                <div class="om-value">
                    <strong>${esc(value)}</strong>
                </div>
                <div class="om-foot">Periode laporan · data demo</div>
            </article>
        `).join('');

        $('heading').textContent = 'Laporan ' + names[tab];

        $('heading-description').textContent = [
            'Ringkasan transaksi, omzet, dan piutang pesanan.',
            'Ringkasan work order, tahapan, dan penanggung jawab produksi.',
            'Ringkasan stok bahan, nilai persediaan, dan status minimum.',
            'Ringkasan kas masuk, kas keluar, dan arus bersih.'
        ][tab];

        const searchTerm = $('search').value.toLowerCase();

        filtered = rows.filter(row =>
            row.filter(value => typeof value !== 'object')
                .join(' ')
                .toLowerCase()
                .includes(searchTerm)
        );

        const totalPages = Math.max(1, Math.ceil(filtered.length / size));
        page = Math.max(1, Math.min(page, totalPages));

        $('head').innerHTML = `
            <tr>
                ${cols.map(column => `<th>${esc(column)}</th>`).join('')}
            </tr>
        `;

        const pageRows = filtered.slice((page - 1) * size, page * size);

        $('body').innerHTML = pageRows.map((row, index) => `
            <tr>
                ${row.map(value => {
            if (typeof value === 'object') {
                const detailIndex = (page - 1) * size + index;
                return `
                            <td>
                                <button type="button" data-detail="${detailIndex}">
                                    Detail
                                </button>
                            </td>
                        `;
            }

            return `<td>${esc(value)}</td>`;
        }).join('')}
            </tr>
        `).join('') || `
            <tr>
                <td colspan="${cols.length}" class="owner-empty">
                    Tidak ada data untuk periode atau pencarian ini.
                </td>
            </tr>
        `;

        renderPagination();
    }

    function renderPagination() {
        const totalPages = Math.max(1, Math.ceil(filtered.length / size));
        const startData = filtered.length ? (page - 1) * size + 1 : 0;
        const endData = Math.min(page * size, filtered.length);

        $('pagination').innerHTML = `
            <div class="report-pagination-info">
                <span>
                    Menampilkan ${startData}–${endData} dari ${filtered.length} data
                </span>

                <label>
                    Tampilkan
                    <select id="size">
                        ${[5, 10, 25, 50].map(number => `
                            <option value="${number}" ${number === size ? 'selected' : ''}>
                                ${number}
                            </option>
                        `).join('')}
                    </select>
                </label>
            </div>

            <div class="page-actions">
                <button
                    type="button"
                    id="prev"
                    aria-label="Halaman sebelumnya"
                    ${page === 1 ? 'disabled' : ''}
                >
                    <span class="material-symbols-outlined">chevron_left</span>
                </button>

                <span class="report-page-number">${page} / ${totalPages}</span>

                <button
                    type="button"
                    id="next"
                    aria-label="Halaman berikutnya"
                    ${page >= totalPages ? 'disabled' : ''}
                >
                    <span class="material-symbols-outlined">chevron_right</span>
                </button>
            </div>
        `;

        $('size').onchange = event => {
            size = Number(event.target.value);
            page = 1;
            build();
        };

        $('prev').onclick = () => {
            if (page > 1) {
                page--;
                build();
            }
        };

        $('next').onclick = () => {
            if (page < totalPages) {
                page++;
                build();
            }
        };
    }

    function setTab(index) {
        tab = index;
        page = 1;
        $('search').value = '';

        renderTabs();
        build();
    }

    $('tabs').addEventListener('click', event => {
        const button = event.target.closest('[data-tab]');
        if (!button) return;

        setTab(Number(button.dataset.tab));
    });

    $('month').addEventListener('input', () => {
        page = 1;
        renderTabs();
        build();
    });

    $('search').addEventListener('input', () => {
        page = 1;
        build();
    });

    // DETAIL LAPORAN
    $('body').addEventListener('click', event => {
        const button = event.target.closest('[data-detail]');
        if (!button) return;

        const selectedRow = filtered[Number(button.dataset.detail)];
        if (!selectedRow) return;

        const item = selectedRow[selectedRow.length - 1];

        if (!item || typeof item !== 'object') return;

        const labels = {
            id: 'Nomor',
            wo: 'Work Order',
            date: 'Tanggal',
            customer: 'Pemesan',
            product: 'Produk',
            qty: 'Jumlah',
            amount: 'Omzet',
            paid: 'Dibayar',
            cs: 'Customer Service',
            status: 'Status',
            stage: 'Tahap',
            name: 'Bahan',
            min: 'Minimum',
            price: 'Harga',
            supplier: 'Supplier',
            account: 'Penanggung jawab',
            category: 'Kategori',
            ref: 'Referensi',
            in: 'Kas masuk',
            out: 'Kas keluar'
        };

        let html = '<h2>Detail Laporan</h2><div class="detail-grid">';

        Object.entries(item).forEach(([key, value]) => {
            if (key === 'owners') return;

            if (['amount', 'paid', 'price', 'in', 'out'].includes(key)) {
                value = money(value);
            }

            if (key === 'stage') {
                value = stages[value] || value;
            }

            html += `
                <div class="detail-item">
                    <small>${esc(labels[key] || key)}</small>
                    <strong>${esc(value)}</strong>
                </div>
            `;
        });

        html += '</div>';

        if (Array.isArray(item.owners)) {
            html += '<h3>Penanggung jawab kegiatan</h3>';

            html += stages.map((stage, index) => `
                <div class="detail-stage">
                    <span>${esc(stage)}</span>
                    <strong>${esc(item.owners[index])}</strong>
                </div>
            `).join('');
        }

        $('detailBody').innerHTML = html;
        $('detail').showModal();
    });

    // EXPORT EXCEL
    const exportRows = () => [
        cols.filter(column => column !== 'Detail'),
        ...filtered.map(row => row.filter(value => typeof value !== 'object'))
    ];

    const summaryRows = () => [
        ['Ringkasan', 'Nilai'],
        ...metrics
    ];

    const exportName = () => `laporan-${tab}-${$('month').value}`;

    $('export').addEventListener('click', () => {
        const table = '<table>' +
            [...summaryRows(), [], ...exportRows()]
                .map(row => '<tr>' + row.map(value => `<td>${esc(value)}</td>`).join('') + '</tr>')
                .join('') +
            '</table>';

        const blob = new Blob(['\ufeff' + table], {
            type: 'application/vnd.ms-excel'
        });

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = exportName() + '.xls';
        link.click();

        URL.revokeObjectURL(url);
    });

    // EXPORT PDF MELALUI PRINT BROWSER
    $('export-pdf').addEventListener('click', () => {
        const printWindow = window.open('', '_blank');

        if (!printWindow) {
            alert('Izinkan pop-up untuk mencetak PDF.');
            return;
        }

        const tableData = exportRows();

        const table = `
            <table>
                <thead>
                    <tr>
                        ${tableData[0].map(value => `<th>${esc(value)}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    ${tableData.slice(1).map(row => `
                        <tr>${row.map(value => `<td>${esc(value)}</td>`).join('')}</tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        printWindow.document.write(`
            <!doctype html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Laporan ${esc(names[tab])}</title>
                <style>
                    @page {
                        size: A4 landscape;
                        margin: 15mm;
                    }

                    * {
                        box-sizing: border-box;
                    }

                    body {
                        font: 12px Arial, sans-serif;
                        color: #231f20;
                        margin: 0;
                    }

                    header {
                        border-bottom: 3px solid #830909;
                        padding-bottom: 14px;
                        margin-bottom: 20px;
                    }

                    .brand {
                        color: #830909;
                        font-size: 11px;
                        font-weight: bold;
                        letter-spacing: 1px;
                    }

                    h1 {
                        font-size: 23px;
                        margin: 8px 0;
                    }

                    p {
                        color: #706767;
                        margin: 5px 0;
                    }

                    table {
                        border-collapse: collapse;
                        width: 100%;
                        margin-top: 18px;
                    }

                    th {
                        background: #830909;
                        color: white;
                        text-align: left;
                        padding: 9px;
                    }

                    td {
                        padding: 8px;
                        border-bottom: 1px solid #e8e5e5;
                    }

                    .summary {
                        width: 100%;
                        table-layout: fixed;
                        border: 1px solid #e8e5e5;
                        margin: 8px 0 22px;
                    }

                    .summary td {
                        padding: 12px 16px;
                        background: #f8f5f5;
                        border-bottom: 1px solid #e8e5e5;
                    }

                    .summary td:first-child {
                        width: 40%;
                        color: #706767;
                        font-weight: 600;
                    }

                    .summary td:last-child {
                        text-align: right;
                        color: #830909;
                    }

                    .summary tr,
                    tr {
                        break-inside: avoid;
                    }

                    tbody tr:nth-child(even) {
                        background: #f7f7f7;
                    }

                    footer {
                        margin-top: 18px;
                        color: #706767;
                        font-size: 10px;
                    }
                </style>
            </head>
            <body>
                <header>
                    <div class="brand">PRESMA KONVEKSI · OWNER</div>
                    <h1>Laporan ${esc(names[tab])}</h1>
                    <p>Periode: ${esc($('month').value)} · ${filtered.length} data</p>
                </header>

                <h2>Ringkasan</h2>

                <table class="summary">
                    <tbody>
                        ${metrics.map(([label, value]) => `
                            <tr>
                                <td>${esc(label)}</td>
                                <td><strong>${esc(value)}</strong></td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>

                ${table}

                <footer>
                    Rekap operasional Presma Konveksi · Data demo
                </footer>
            </body>
            </html>
        `);

        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    });

    // INISIALISASI HALAMAN
    renderTabs();
    build();
})();
