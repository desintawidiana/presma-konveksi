
@extends('layout.owner')

@section('title', 'Keuangan & Arus Kas | Owner')

@section('content')

@vite('resources/css/owner/keuangan.css')

<main class="owner-main" data-owner-table-page>

    <div class="owner-page-heading">
        <div>
            <h1>Keuangan & Arus Kas</h1>
            <p>Ringkasan pemasukan, pengeluaran, piutang, dan transaksi usaha.</p>
        </div>

        <div class="owner-actions">
            <button class="owner-btn" data-open-modal="finance-modal">
                <span class="material-symbols-outlined">add</span>
                Catat Pengeluaran
            </button>
        </div>
    </div>

    <p
        id="k-feedback"
        style="font-size:12px;margin:0 0 10px"
        aria-live="polite">
    </p>

    <section class="owner-grid owner-metrics">

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Total Pemasukan</span>
                <span class="om-icon">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>

            <div class="om-value">
                <strong id="k-pemasukan">-</strong>
            </div>

            <div class="om-foot">
                <span class="material-symbols-outlined">info</span>
                <span id="k-pemasukan-note">Order lunas &amp; selesai</span>
            </div>
        </article>

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Total Pengeluaran</span>
                <span class="om-icon">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>

            <div class="om-value">
                <strong id="k-pengeluaran">-</strong>
            </div>

            <div class="om-foot">
                <span class="material-symbols-outlined">info</span>
                <span id="k-bulan-note">&nbsp;</span>
            </div>
        </article>

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Saldo Bersih</span>
                <span class="om-icon">
                    <span class="material-symbols-outlined">account_balance_wallet</span>
                </span>
            </div>

            <div class="om-value">
                <strong id="k-saldo">-</strong>
            </div>

            <div class="om-foot">
                <span class="material-symbols-outlined">info</span>
                <span id="k-saldo-note">Uang diterima − pengeluaran</span>
            </div>
        </article>

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Piutang Berjalan</span>
                <span class="om-icon">
                    <span class="material-symbols-outlined">receipt_long</span>
                </span>
            </div>

            <div class="om-value">
                <strong id="k-piutang">-</strong>
            </div>

            <div class="om-foot">
                <span class="material-symbols-outlined">info</span>
                <span id="k-piutang-note">&nbsp;</span>
            </div>
        </article>

    </section>

    <section class="owner-card owner-panel finance-panel">

        <div class="owner-panel-heading">
            <div>
                <h2>Arus Kas Bulanan</h2>
                <p>Perbandingan pemasukan dan pengeluaran usaha.</p>
            </div>

            <span class="owner-badge" id="finance-caption"></span>
        </div>

        <div class="finance-controls">

            <label for="finance-period">Periode akhir</label>

            <input
                id="finance-period"
                type="month">

            <select
                id="finance-range"
                aria-label="Rentang periode">

                <option value="3">3 bulan</option>
                <option value="6" selected>6 bulan</option>
                <option value="12">12 bulan</option>

            </select>

        </div>

        <style>
            .finance-panel {
                font-family: inherit;
            }

            .finance-controls,
            .finance-legend {
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: wrap;
                margin: 14px 0;
            }

            .finance-controls label {
                font-size: 11px;
            }

            .finance-controls input,
            .finance-controls select {
                font: inherit;
                font-size: 12px;
                padding: 6px 10px;
                border: 1px solid #d9dfe3;
                border-radius: 8px;
                background: white;
            }

            .finance-legend {
                font-size: 12px;
            }

            .finance-dot {
                display: inline-block;
                width: 9px;
                height: 9px;
                border-radius: 50%;
                margin-right: 6px;
            }

            .finance-chart-scroll {
                overflow-x: auto;
            }

            .finance-svg {
                display: block;
                width: 100%;
                min-width: 640px;
                height: auto;
                font: inherit;
                font-size: 12px;
            }
        </style>

        <div class="finance-chart-scroll">
            <svg
                id="finance-chart"
                class="finance-svg"
                role="img"
                aria-label="Grafik garis arus kas bulanan"
                viewBox="0 0 960 330">
            </svg>
        </div>

        <div class="finance-legend">
            <span>
                <i
                    class="finance-dot"
                    style="background:#247342">
                </i>
                Pemasukan (+)
            </span>

            <span>
                <i
                    class="finance-dot"
                    style="background:#a31b1b">
                </i>
                Pengeluaran (−)
            </span>
        </div>

    </section>

    <section class="owner-card">

        <div class="owner-toolbar">

            <label class="owner-search">
                <span class="material-symbols-outlined">search</span>

                <input
                    id="owner-search"
                    placeholder="Cari transaksi, invoice, atau customer...">
            </label>

            <div class="owner-filters" data-filters>
                <button class="owner-filter active" data-filter="all">
                    Semua
                </button>

                <button class="owner-filter" data-filter="masuk">
                    Pemasukan
                </button>

                <button class="owner-filter" data-filter="keluar">
                    Pengeluaran
                </button>

                <button class="owner-filter" data-filter="piutang">
                    Piutang
                </button>
            </div>

        </div>

        <div class="owner-table-wrap">

            <table class="owner-table" id="owner-data-table">

                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Referensi</th>
                        <th>Kategori</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="k-rows">
                    <tr>
                        <td colspan="7">Memuat data...</td>
                    </tr>
                </tbody>

            </table>

        </div>

        <div class="owner-table-footer">
            <span id="owner-table-count">&nbsp;</span>
            <span>
                Data dari database. Pemasukan tercatat otomatis dari pembayaran order di halaman CS.
            </span>
        </div>

    </section>

    <div class="owner-modal" id="finance-modal">

        <div
            class="owner-modal-backdrop"
            data-close-modal>
        </div>

        <section class="owner-modal-content">

            <button
                class="owner-modal-close"
                type="button"
                data-close-modal>
                <span class="material-symbols-outlined">close</span>
            </button>

            <h2 style="font-size:16px;font-weight:700">
                Catat Pengeluaran
            </h2>

            <form class="owner-form-grid" id="finance-form">

                <div class="owner-field">
                    <label>Tanggal</label>
                    <input
                        type="date"
                        name="tanggal"
                        required>
                </div>

                <div class="owner-field">
                    <label>Kategori</label>
                    <select
                        name="kategori"
                        id="finance-kategori"
                        required>
                    </select>
                </div>

                <div class="owner-field full">
                    <label>Keterangan</label>
                    <input
                        name="keterangan"
                        required
                        maxlength="255"
                        placeholder="Contoh: Biaya listrik workshop">
                </div>

                <div class="owner-field">
                    <label>Jumlah (Rp)</label>
                    <input
                        type="number"
                        name="jumlah"
                        min="1"
                        step="1"
                        required>
                </div>

                <p
                    class="full"
                    id="finance-modal-msg"
                    style="font-size:12px;margin:0">
                </p>

                <div class="owner-modal-actions full">

                    <button
                        type="button"
                        class="owner-btn-light"
                        data-close-modal>
                        Batal
                    </button>

                    <button
                        class="owner-btn"
                        type="submit">
                        Simpan
                    </button>

                </div>

            </form>

        </section>

    </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const csrf =
        document.querySelector('meta[name="csrf-token"]')?.content || '';

    const api = async (url, opt = {}) => {

        const r = await fetch(url, {
            credentials: 'same-origin',

            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },

            ...opt
        });

        const j = await r.json().catch(() => ({}));

        if (!r.ok) {

            const first = j.errors
                ? Object.values(j.errors)[0]?.[0]
                : null;

            throw new Error(
                first || j.message || `Permintaan gagal (${r.status})`
            );

        }

        return j;

    };

    const $ = id => document.getElementById(id);

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c]));

    const rupiah = n =>
        'Rp ' + Number(n || 0).toLocaleString('id-ID', {
            maximumFractionDigits: 0
        });

    const ringkas = n => {

        n = Number(n || 0);

        const a = Math.abs(n);

        if (a >= 1e9) {
            return 'Rp ' + (n / 1e9).toLocaleString('id-ID', {
                maximumFractionDigits: 2
            }) + ' M';
        }

        if (a >= 1e6) {
            return 'Rp ' + (n / 1e6).toLocaleString('id-ID', {
                maximumFractionDigits: 2
            }) + ' jt';
        }

        return rupiah(n);

    };

    const tgl = d => {

        const x = new Date(String(d).slice(0, 10) + 'T00:00:00');

        return isNaN(x)
            ? esc(d)
            : x.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });

    };

    const hariIni = new Date().toLocaleDateString('en-CA');

    const p = $('finance-period');
    const r = $('finance-range');
    const svg = $('finance-chart');

    p.value = hariIni.slice(0, 7);

    const pesan = (t, ok) => {

        const el = $('k-feedback');

        el.textContent = t;
        el.style.color = ok ? '#27633b' : '#b42318';

    };

    // Menggambar grafik arus kas
    const gambar = (arus, bulanAkhir) => {

        const n = arus.length;

        const fmt = v =>
            new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 2
            }).format(v);

        const bulan = arus.map(a => ({
            m: new Date(a.bulan + '-01T12:00:00'),
            a: a.masuk / 1e6,
            b: a.keluar / 1e6
        }));

        const max =
            (Math.max(
                ...bulan.map(v => Math.max(v.a, v.b)),
                0
            ) || 1) * 1.2;

        const x = i => 65 + i * 860 / Math.max(1, n - 1);
        const y = v => 270 - v / max * 220;

        let h = '';

        for (let j = 0; j <= 4; j++) {

            const v = max * j / 4;
            const yy = y(v);

            h += `
                <line
                    x1="65"
                    x2="925"
                    y1="${yy}"
                    y2="${yy}"
                    stroke="#e5e7eb"
                />

                <text
                    x="55"
                    y="${yy + 4}"
                    text-anchor="end"
                    fill="#777">
                    ${fmt(v)}
                </text>
            `;

        }

        bulan.forEach((v, i) => {

            h += `
                <text
                    x="${x(i)}"
                    y="295"
                    text-anchor="middle"
                    fill="#666">
                    ${v.m.toLocaleDateString('id-ID', {
                        month: 'short',
                        year: '2-digit'
                    })}
                </text>
            `;

        });

        [
            ['a', '#247342', '+'],
            ['b', '#a31b1b', '−']
        ].forEach(([key, color, sign]) => {

            h += `
                <polyline
                    fill="none"
                    stroke="${color}"
                    stroke-width="3"
                    stroke-linejoin="round"
                    points="${bulan.map((v, i) =>
                        x(i) + ',' + y(v[key])
                    ).join(' ')}"
                />
            `;

            bulan.forEach((v, i) => {

                const xx = x(i);
                const yy = y(v[key]);

                h += `
                    <circle
                        cx="${xx}"
                        cy="${yy}"
                        r="4.5"
                        fill="${color}"
                        stroke="white"
                        stroke-width="2">

                        <title>
                            ${sign} Rp ${fmt(v[key])} juta
                        </title>
                    </circle>

                    <text
                        x="${xx}"
                        y="${yy - 10}"
                        text-anchor="middle"
                        fill="${color}"
                        font-weight="600"
                        font-size="11">
                        ${sign}${fmt(v[key])}
                    </text>
                `;

            });

        });

        svg.innerHTML = h;

        if (bulan.length) {

            $('finance-caption').textContent =
                bulan[0].m.toLocaleDateString('id-ID', {
                    month: 'short',
                    year: 'numeric'
                }) +
                ' – ' +
                new Date(bulanAkhir + '-01T12:00:00')
                    .toLocaleDateString('id-ID', {
                        month: 'short',
                        year: 'numeric'
                    }) +
                ' · Rp juta';

        }

    };

    const warnaStatus = s =>
        s === 'Menunggu'
            ? 'orange'
            : s === 'Order dibatalkan'
                ? 'red'
                : 'green';

    // Menampilkan data keuangan
    const render = j => {

        const s = j.ringkasan;

        const namaBulan = new Date(
            s.bulan + '-01T12:00:00'
        ).toLocaleDateString('id-ID', {
            month: 'long',
            year: 'numeric'
        });

        $('k-pemasukan').textContent = ringkas(s.pemasukan);

        $('k-pemasukan-note').textContent =
            `Order lunas & selesai · kas masuk ${ringkas(s.uang_diterima)}`;

        $('k-pengeluaran').textContent = ringkas(s.pengeluaran);

        $('k-bulan-note').textContent = namaBulan;

        $('k-saldo').textContent = ringkas(s.saldo_kas);

        $('k-saldo-note').innerHTML = `
            <span class="owner-badge ${s.saldo_kas < 0 ? 'red' : 'green'}">
                ${s.saldo_kas < 0 ? 'Negatif' : 'Positif'}
            </span>
            uang diterima − pengeluaran
        `;

        $('k-piutang').textContent = ringkas(s.piutang);

        $('k-piutang-note').textContent =
            `${s.invoice_belum_lunas} invoice belum lunas`;

        gambar(j.arus_kas, s.bulan);

        $('k-rows').innerHTML = j.transaksi.map(t => {

            const tanda =
                t.state === 'masuk'
                    ? '+ '
                    : t.state === 'keluar'
                        ? '− '
                        : '';

            const warna =
                t.state === 'masuk'
                    ? 'color:#247342;font-weight:700'
                    : t.state === 'keluar'
                        ? 'color:#a31b1b;font-weight:700'
                        : '';

            return `
                <tr data-state="${esc(t.state)}">

                    <td>${tgl(t.tanggal)}</td>

                    <td>
                        <strong>${esc(t.keterangan)}</strong>
                    </td>

                    <td>${esc(t.referensi)}</td>

                    <td>${esc(t.kategori)}</td>

                    <td>${esc(t.metode)}</td>

                    <td style="${warna}">
                        ${tanda}${rupiah(t.jumlah)}
                    </td>

                    <td>
                        <span class="owner-badge ${warnaStatus(t.status)}">
                            ${esc(t.status)}
                        </span>
                    </td>

                </tr>
            `;

        }).join('') || `
            <tr>
                <td colspan="7">Belum ada transaksi tercatat.</td>
            </tr>
        `;

        $('owner-table-count').textContent =
            `Menampilkan ${j.transaksi.length} transaksi`;

        $('finance-kategori').innerHTML = j.kategori.map(k => `
            <option value="${esc(k)}">
                ${esc(k.charAt(0) + k.slice(1).toLowerCase())}
            </option>
        `).join('');

    };

    // Memuat data keuangan dari database
    const muat = async () => {

        if (!p.value) return;

        render(
            await api(
                `/api/owner/keuangan?bulan=${p.value}&rentang=${r.value}`
            )
        );

    };

    p.onchange = () =>
        muat().catch(e => pesan(e.message, false));

    r.onchange = p.onchange;

    // Membuka modal pengeluaran
    document
        .querySelector('[data-open-modal="finance-modal"]')
        .addEventListener('click', () => {

            $('finance-form').elements.tanggal.value = hariIni;
            $('finance-modal-msg').textContent = '';

        });

    // Menyimpan pengeluaran
    $('finance-form').addEventListener('submit', async e => {

        e.preventDefault();

        const form = e.currentTarget;

        const btn = form.querySelector('button[type=submit]');

        const d = Object.fromEntries(new FormData(form));

        btn.disabled = true;

        try {

            await api('/api/owner/pengeluaran', {
                method: 'POST',

                body: JSON.stringify({
                    tanggal: d.tanggal,
                    kategori: d.kategori,
                    jumlah: Number(d.jumlah),
                    keterangan: d.keterangan.trim()
                })
            });

            form.reset();

            $('finance-modal').classList.remove('open');

            await muat();

            pesan(
                'Pengeluaran tersimpan dan sudah masuk ke laporan.',
                true
            );

        } catch (err) {

            const m = $('finance-modal-msg');

            m.textContent = err.message;
            m.style.color = '#b42318';

        } finally {

            btn.disabled = false;

        }

    });

    // Menutup modal
    document.querySelectorAll('[data-close-modal]').forEach(el => {

        el.addEventListener('click', () => {

            $('finance-modal').classList.remove('open');

        });

    });

    // Memuat data awal
    muat().catch(err => {

        $('k-rows').innerHTML = `
            <tr>
                <td colspan="7">
                    Gagal memuat data: ${esc(err.message)}
                </td>
            </tr>
        `;

        pesan(err.message, false);

    });

});
</script>

@endsection
