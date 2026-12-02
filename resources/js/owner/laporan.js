// Laporan & Analitik Owner. Data dari /api/owner/laporan (per bulan) dan /api/stok (kondisi stok saat ini).
(() => {
    const $ = id => document.getElementById(id);

    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[char]);

    const money = value => 'Rp ' + Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const num = value => Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const tgl = d => {
        if (!d) return '-';
        const x = new Date(String(d).slice(0, 10) + 'T00:00:00');
        return isNaN(x) ? String(d) : x.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    const now = new Date();
    const currentMonth = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
    $('month').value = currentMonth;

    const names = ['Order / Penjualan', 'Produksi', 'Inventaris', 'Keuangan'];
    const descriptions = [
        'Order yang dikonfirmasi pada periode ini, nilai, dan piutangnya.',
        'Setiap perubahan tahap produksi beserta penanggung jawabnya.',
        'Kondisi stok bahan saat ini dan status minimumnya.',
        'Uang masuk dari pembayaran order dan pengeluaran pada periode ini.'
    ];

    let tab = 0;
    let page = 1;
    let size = 10;
    let rows = [];
    let filtered = [];
    let cols = [];
    let metrics = [];
    let loadError = '';
    let loading = false;

    const cache = {};      // data laporan per bulan
    let stok = null;       // data stok (tidak bergantung bulan)

    const getJson = async url => {
        const r = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(j.message || `Permintaan gagal (${r.status})`);
        return j;
    };

    const ambilBulan = async bulan => cache[bulan] || (cache[bulan] = await getJson('/api/owner/laporan?bulan=' + bulan));
    const ambilStok = async () => stok || (stok = await getJson('/api/stok'));

    const current = () => cache[$('month').value] || null;

    function renderTabs() {
        $('tabs').innerHTML = names.map((name, index) => `
            <button type="button" class="${index === tab ? 'active' : ''}" data-tab="${index}"
                role="tab" aria-selected="${index === tab}">
                <span>${esc(name)}</span>
            </button>
        `).join('');
    }

    function renderCsPanel() {
        const d = current();
        const show = tab === 0 && !loadError && d && Array.isArray(d.per_cs);
        $('cs-panel').hidden = !show;
        if (!show) return;

        const terbesar = Math.max(...d.per_cs.map(c => Number(c.nilai)), 1);
        $('cs-bars').innerHTML = d.per_cs.map(c => `
            <div class="owner-stat-row">
                <div>
                    <span>${esc(c.nama)} · ${num(c.order)} order · ${num(c.pcs)} pcs</span>
                    <b>${money(c.nilai)}</b>
                </div>
                <div class="owner-progress"><span style="width:${Number(c.nilai) / terbesar * 100}%"></span></div>
            </div>
        `).join('') || '<p class="owner-subtext">Belum ada order yang dikonfirmasi pada periode ini.</p>';
    }

    function build() {
        const d = current();
        const kegiatan = d ? d.kegiatan : [];

        if (!loadError) {
            if (tab === 0 && d) {
                const list = kegiatan.filter(k => k.kegiatan === 'Penjualan');

                cols = ['Tanggal', 'Order', 'Pemesan', 'Produk', 'Pcs', 'CS', 'Omzet', 'Piutang', 'Detail'];

                rows = list.map(k => [
                    tgl(k.tanggal),
                    k.kode_order,
                    k.customer + (k.instansi ? ' · ' + k.instansi : ''),
                    k.produk,
                    num(k.pcs),
                    k.petugas,
                    money(k.nilai),
                    money(k.piutang),
                    {
                        'Tanggal konfirmasi': tgl(k.tanggal),
                        'Order': k.kode_order,
                        'Pemesan': k.customer,
                        'Instansi': k.instansi || '-',
                        'Produk': k.produk,
                        'Jumlah': num(k.pcs) + ' pcs',
                        'Customer Service': k.petugas,
                        'Nilai order': money(k.nilai),
                        'Sisa pembayaran': money(k.piutang)
                    }
                ]);

                metrics = [
                    ['Order', num(d.metrik.pesanan)],
                    ['Omzet', money(d.metrik.penjualan)],
                    ['Volume pcs', num(list.reduce((s, k) => s + Number(k.pcs || 0), 0))],
                    ['Piutang', money(list.reduce((s, k) => s + Number(k.piutang || 0), 0))]
                ];
            }

            if (tab === 1 && d) {
                const list = kegiatan.filter(k => k.kegiatan === 'Produksi');

                cols = ['Tanggal', 'Order', 'Pemesan', 'Produk', 'Pcs', 'Perubahan Tahap', 'PJ Tahap', 'Detail'];

                rows = list.map(k => [
                    tgl(k.tanggal),
                    k.kode_order,
                    k.customer,
                    k.produk,
                    num(k.pcs),
                    `${k.tahap_sebelumnya} → ${k.tahap_baru}`,
                    k.petugas,
                    {
                        'Tanggal': tgl(k.tanggal),
                        'Order': k.kode_order,
                        'Pemesan': k.customer,
                        'Produk': k.produk,
                        'Jumlah': num(k.pcs) + ' pcs',
                        'Dari tahap': k.tahap_sebelumnya,
                        'Ke tahap': k.tahap_baru,
                        'Penanggung jawab': k.petugas
                    }
                ]);

                const pj = new Set(list.map(k => k.petugas).filter(p => p && p !== '-'));
                metrics = [
                    ['Perubahan tahap', num(list.length)],
                    ['Order diproses', num(new Set(list.map(k => k.kode_order)).size)],
                    ['Order selesai', num(d.metrik.produksi_selesai)],
                    ['Penanggung jawab', num(pj.size)]
                ];
            }

            if (tab === 2 && stok) {
                const list = stok.data;
                const status = b => Number(b.stok_tersedia) <= 0 ? 'Habis' : Number(b.menipis) === 1 ? 'Menipis' : 'Aman';

                cols = ['Bahan', 'Jenis', 'Supplier', 'Stok', 'Minimum', 'Status', 'Lokasi', 'Detail'];

                rows = list.map(b => [
                    [b.nama, b.warna].filter(Boolean).join(' '),
                    b.jenis_bahan || '-',
                    b.supplier || '-',
                    `${num(b.stok_tersedia)} ${b.satuan}`,
                    `${num(b.stok_minimum)} ${b.satuan}`,
                    status(b),
                    b.lokasi || '-',
                    {
                        'Bahan': [b.nama, b.warna].filter(Boolean).join(' '),
                        'Jenis': b.jenis_bahan || '-',
                        'Supplier': b.supplier || '-',
                        'Stok tersedia': `${num(b.stok_tersedia)} ${b.satuan}`,
                        'Stok minimum': `${num(b.stok_minimum)} ${b.satuan}`,
                        'Status': status(b),
                        'Lokasi': b.lokasi || '-',
                        'Bahan penting': Number(b.penting) === 1 ? 'Ya' : 'Tidak'
                    }
                ]);

                metrics = [
                    ['Jenis bahan', num(stok.ringkasan.total)],
                    ['Aman', num(stok.ringkasan.aman)],
                    ['Menipis', num(stok.ringkasan.menipis)],
                    ['Habis', num(stok.ringkasan.habis)]
                ];
            }

            if (tab === 3 && d) {
                const list = kegiatan.filter(k => k.arus === 'Pemasukan' || k.arus === 'Pengeluaran');
                const kategori = k => k.kegiatan === 'Pembelian' ? 'Pembelian bahan'
                    : k.arus === 'Pemasukan' ? 'Pembayaran order' : k.mitra;
                const mitra = k => (k.kegiatan === 'Keuangan' && k.arus === 'Pengeluaran') ? '-' : k.mitra;
                const masuk = k => k.arus === 'Pemasukan' ? Number(k.nilai) : 0;
                const keluar = k => k.arus === 'Pengeluaran' ? Number(k.nilai) : 0;

                cols = ['Tanggal', 'Keterangan', 'Mitra', 'Kategori', 'Kas Masuk', 'Kas Keluar', 'PJ', 'Detail'];

                rows = list.map(k => [
                    tgl(k.tanggal),
                    k.nama,
                    mitra(k),
                    kategori(k),
                    money(masuk(k)),
                    money(keluar(k)),
                    k.petugas,
                    {
                        'Tanggal': tgl(k.tanggal),
                        'Keterangan': k.nama,
                        'Mitra': mitra(k),
                        'Kategori': kategori(k),
                        'Kas masuk': money(masuk(k)),
                        'Kas keluar': money(keluar(k)),
                        'Dicatat oleh': k.petugas
                    }
                ]);

                const totalMasuk = list.reduce((s, k) => s + masuk(k), 0);
                const totalKeluar = list.reduce((s, k) => s + keluar(k), 0);
                metrics = [
                    ['Masuk', money(totalMasuk)],
                    ['Keluar', money(totalKeluar)],
                    ['Arus bersih', money(totalMasuk - totalKeluar)],
                    ['Transaksi', num(list.length)]
                ];
            }
        } else {
            rows = [];
            metrics = [];
        }

        const periode = tab === 2 ? 'Kondisi stok saat ini' : 'Periode laporan';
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
                <div class="om-foot">${periode}</div>
            </article>
        `).join('');

        $('heading').textContent = 'Laporan ' + names[tab];
        $('heading-description').textContent = descriptions[tab];

        const searchTerm = $('search').value.toLowerCase();

        filtered = rows.filter(row =>
            row.filter(value => typeof value !== 'object')
                .join(' ')
                .toLowerCase()
                .includes(searchTerm)
        );

        const totalPages = Math.max(1, Math.ceil(filtered.length / size));
        page = Math.max(1, Math.min(page, totalPages));

        $('head').innerHTML = `<tr>${cols.map(column => `<th>${esc(column)}</th>`).join('')}</tr>`;

        const pageRows = filtered.slice((page - 1) * size, page * size);
        const colspan = cols.length || 1;

        if (loading) {
            $('body').innerHTML = `<tr><td colspan="${colspan}" class="owner-empty">Memuat data...</td></tr>`;
        } else if (loadError) {
            $('body').innerHTML = `<tr><td colspan="${colspan}" class="owner-empty">Gagal memuat laporan: ${esc(loadError)}</td></tr>`;
        } else {
            $('body').innerHTML = pageRows.map((row, index) => `
                <tr>
                    ${row.map(value => {
                        if (typeof value === 'object') {
                            const detailIndex = (page - 1) * size + index;
                            return `<td><button type="button" data-detail="${detailIndex}">Detail</button></td>`;
                        }
                        return `<td>${esc(value)}</td>`;
                    }).join('')}
                </tr>
            `).join('') || `
                <tr>
                    <td colspan="${colspan}" class="owner-empty">
                        Tidak ada data untuk periode atau pencarian ini.
                    </td>
                </tr>
            `;
        }

        renderCsPanel();
        renderPagination();
    }

    function renderPagination() {
        const totalPages = Math.max(1, Math.ceil(filtered.length / size));
        const startData = filtered.length ? (page - 1) * size + 1 : 0;
        const endData = Math.min(page * size, filtered.length);

        $('pagination').innerHTML = `
            <div class="report-pagination-info">
                <span>Menampilkan ${startData}–${endData} dari ${filtered.length} data</span>

                <label>
                    Tampilkan
                    <select id="size">
                        ${[5, 10, 25, 50].map(number => `
                            <option value="${number}" ${number === size ? 'selected' : ''}>${number}</option>
                        `).join('')}
                    </select>
                </label>
            </div>

            <div class="page-actions">
                <button type="button" id="prev" aria-label="Halaman sebelumnya" ${page === 1 ? 'disabled' : ''}>
                    <span class="material-symbols-outlined">chevron_left</span>
                </button>

                <span class="report-page-number">${page} / ${totalPages}</span>

                <button type="button" id="next" aria-label="Halaman berikutnya" ${page >= totalPages ? 'disabled' : ''}>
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

    // Ambil data yang dibutuhkan tab/bulan aktif, lalu gambar ulang.
    let permintaan = 0;
    async function refresh() {
        const id = ++permintaan;
        loadError = '';
        loading = true;
        page = 1;
        build();

        try {
            if (tab === 2) {
                await ambilStok();
            } else if ($('month').value) {
                await ambilBulan($('month').value);
            }
        } catch (err) {
            if (id !== permintaan) return;
            loadError = err.message;
        }

        if (id !== permintaan) return; // permintaan yang lebih baru sudah berjalan
        loading = false;
        build();
    }

    function setTab(index) {
        tab = index;
        $('search').value = '';
        renderTabs();
        refresh();
    }

    $('tabs').addEventListener('click', event => {
        const button = event.target.closest('[data-tab]');
        if (!button) return;

        setTab(Number(button.dataset.tab));
    });

    $('month').addEventListener('input', () => {
        if (!$('month').value) return;
        refresh();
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

        let html = '<h2>Detail Laporan</h2><div class="detail-grid">';

        Object.entries(item).forEach(([label, value]) => {
            html += `
                <div class="detail-item">
                    <small>${esc(label)}</small>
                    <strong>${esc(value)}</strong>
                </div>
            `;
        });

        html += '</div>';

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
        if (!rows.length && !metrics.length) return;

        const table = '<table>' +
            [...summaryRows(), [], ...exportRows()]
                .map(row => '<tr>' + row.map(value => `<td>${esc(value)}</td>`).join('') + '</tr>')
                .join('') +
            '</table>';

        const blob = new Blob(['\ufeff' + table], { type: 'application/vnd.ms-excel' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = exportName() + '.xls';
        link.click();

        URL.revokeObjectURL(url);
    });

    // EXPORT PDF MELALUI PRINT BROWSER
    $('export-pdf').addEventListener('click', () => {
        if (!rows.length && !metrics.length) return;

        const printWindow = window.open('', '_blank');

        if (!printWindow) {
            alert('Izinkan pop-up untuk mencetak PDF.');
            return;
        }

        const tableData = exportRows();

        const table = `
            <table>
                <thead>
                    <tr>${tableData[0].map(value => `<th>${esc(value)}</th>`).join('')}</tr>
                </thead>
                <tbody>
                    ${tableData.slice(1).map(row => `
                        <tr>${row.map(value => `<td>${esc(value)}</td>`).join('')}</tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        const periodeLabel = tab === 2 ? 'Kondisi stok saat ini' : 'Periode: ' + esc($('month').value);

        printWindow.document.write(`
            <!doctype html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>Laporan ${esc(names[tab])}</title>
                <style>
                    @page { size: A4 landscape; margin: 15mm; }
                    * { box-sizing: border-box; }
                    body { font: 12px Arial, sans-serif; color: #231f20; margin: 0; }
                    header { border-bottom: 3px solid #830909; padding-bottom: 14px; margin-bottom: 20px; }
                    .brand { color: #830909; font-size: 11px; font-weight: bold; letter-spacing: 1px; }
                    h1 { font-size: 23px; margin: 8px 0; }
                    p { color: #706767; margin: 5px 0; }
                    table { border-collapse: collapse; width: 100%; margin-top: 18px; }
                    th { background: #830909; color: white; text-align: left; padding: 9px; }
                    td { padding: 8px; border-bottom: 1px solid #e8e5e5; }
                    .summary { width: 100%; table-layout: fixed; border: 1px solid #e8e5e5; margin: 8px 0 22px; }
                    .summary td { padding: 12px 16px; background: #f8f5f5; border-bottom: 1px solid #e8e5e5; }
                    .summary td:first-child { width: 40%; color: #706767; font-weight: 600; }
                    .summary td:last-child { text-align: right; color: #830909; }
                    .summary tr, tr { break-inside: avoid; }
                    tbody tr:nth-child(even) { background: #f7f7f7; }
                    footer { margin-top: 18px; color: #706767; font-size: 10px; }
                </style>
            </head>
            <body>
                <header>
                    <div class="brand">PRESMA KONVEKSI · OWNER</div>
                    <h1>Laporan ${esc(names[tab])}</h1>
                    <p>${periodeLabel} · ${filtered.length} data</p>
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

                <footer>Rekap operasional Presma Konveksi · dicetak ${esc(new Date().toLocaleString('id-ID'))}</footer>
            </body>
            </html>
        `);

        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    });

    // INISIALISASI HALAMAN
    renderTabs();
    refresh();
})();
