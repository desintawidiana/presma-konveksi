
@extends('layout.owner')

@section('title', 'Dashboard Owner | Presma Operations')

@section('content')
<main class="owner-main owner-dashboard-page">

    {{-- HEADER FRONTEND --}}
    <div class="owner-page-heading dashboard-heading">
        <div>
            <h1>Dashboard</h1>
            <p>Ringkasan menyeluruh operasional Presma Konveksi.</p>
        </div>
        <div class="owner-actions">
            <span class="owner-badge" id="d-periode">Periode</span>
            <a class="owner-btn-light" href="{{ route('owner.laporan') }}">
                Lihat Laporan
            </a>
        </div>
    </div>

    <p id="d-feedback" style="font-size:12px;margin:0 0 10px" aria-live="polite"></p>

    {{-- STATISTIK UTAMA FRONTEND --}}
    <section class="owner-grid owner-metrics dashboard-metrics">
        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Order Aktif
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">shopping_bag</span>
                </span>
            </div>
            <strong id="d-aktif">-</strong>
            <small>Pesanan berjalan seluruh tim</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Dalam Produksi
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">precision_manufacturing</span>
                </span>
            </div>
            <strong id="d-produksi">-</strong>
            <small id="d-produksi-note">Memuat data...</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Pendapatan Bulan Ini
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>
            <strong id="d-pendapatan">-</strong>
            <small id="d-pendapatan-note">Memuat data...</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Stok Perlu Perhatian
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">inventory_2</span>
                </span>
            </div>
            <strong id="d-stok">-</strong>
            <small id="d-stok-note">Memuat data...</small>
        </article>
    </section>

    {{-- RINGKASAN OPERASIONAL DAN KEUANGAN FRONTEND --}}
    <section class="dashboard-middle-grid">

        {{-- OPERASIONAL --}}
        <section class="owner-card owner-panel">
            <div class="owner-panel-heading">
                <div>
                    <h2>Ringkasan Operasional</h2>
                    <p>Distribusi pekerjaan dan status tim saat ini</p>
                </div>
                <a class="owner-panel-link" href="{{ route('owner.produksi') }}">
                    Detail produksi →
                </a>
            </div>

            <div class="dashboard-status-list">
                <div class="dashboard-status-item">
                    <div>
                        <small>Pesanan Baru</small>
                        <strong id="d-baru">-</strong>
                    </div>
                    <span class="owner-badge orange">Perlu verifikasi</span>
                    <div class="dashboard-status-track orange-track">
                        <span id="bar-baru" style="width:0%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Dalam Produksi</small>
                        <strong id="d-produksi2">-</strong>
                    </div>
                    <span class="owner-badge blue">Berjalan</span>
                    <div class="dashboard-status-track blue-track">
                        <span id="bar-produksi" style="width:0%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Menunggu QC</small>
                        <strong id="d-qc">-</strong>
                    </div>
                    <span class="owner-badge orange">Perlu diperiksa</span>
                    <div class="dashboard-status-track orange-track">
                        <span id="bar-qc" style="width:0%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Selesai</small>
                        <strong id="d-selesai">-</strong>
                    </div>
                    <span class="owner-badge green">Siap / terkirim</span>
                    <div class="dashboard-status-track green-track">
                        <span id="bar-selesai" style="width:0%"></span>
                    </div>
                </div>
            </div>
        </section>

        {{-- KEUANGAN --}}
        <section class="owner-card owner-panel">
            <div class="owner-panel-heading">
                <div>
                    <h2>Ringkasan Keuangan</h2>
                    <p id="d-bulan-label">Bulan ini</p>
                </div>
                <a href="{{ route('owner.keuangan') }}" class="owner-panel-link">
                    Detail →
                </a>
            </div>

            <div class="owner-stat-list">
                <div class="owner-stat-row">
                    <div>
                        <span>Total Pemasukan</span>
                        <b id="d-pemasukan">-</b>
                    </div>
                    <div class="owner-progress">
                        <span id="bar-pemasukan" style="width:0%"></span>
                    </div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Pengeluaran</span>
                        <b id="d-pengeluaran">-</b>
                    </div>
                    <div class="owner-progress">
                        <span id="bar-pengeluaran" style="width:0%"></span>
                    </div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Piutang Berjalan</span>
                        <b id="d-piutang">-</b>
                    </div>
                    <div class="owner-progress">
                        <span id="bar-piutang" style="width:0%"></span>
                    </div>
                </div>
            </div>

            <div class="owner-note dashboard-net-income">
                Saldo bersih operasional:
                <b id="d-saldo">-</b>
            </div>

            <div style="margin-top:12px;font-size:11px">
                <span id="d-target-info">Target bulan ini belum diatur.</span>
                <button type="button" class="owner-btn-light"
                    id="d-target-toggle" style="margin-left:6px">
                    Atur target
                </button>

                <form id="d-target-form" hidden style="margin-top:8px">
                    <div style="display:flex;gap:6px;align-items:center">
                        <input type="number" min="0" step="1000"
                            id="d-target-input"
                            placeholder="Target pemasukan (Rp)"
                            required
                            style="flex:1;padding:6px 8px;border:1px solid #d9dfe3;border-radius:8px">
                        <button type="submit" class="owner-btn-light">Simpan</button>
                    </div>
                </form>
            </div>
        </section>
    </section>

    {{-- ORDER TERBARU DAN PERLU PERHATIAN --}}
    <section class="dashboard-lower-grid">

        <section class="owner-card dashboard-order-card">
            <div class="owner-panel owner-panel-heading">
                <div>
                    <h2>Order Terbaru &amp; Perlu Perhatian</h2>
                    <p>Monitoring pesanan aktif dari Customer Service dan Produksi</p>
                </div>
                <a href="{{ route('owner.order') }}" class="owner-panel-link">
                    Semua order →
                </a>
            </div>

            <div class="owner-table-wrap">
                <table class="owner-table dashboard-table">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Customer / Produk</th>
                            <th>PJ CS</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>PIC Produksi</th>
                        </tr>
                    </thead>
                    <tbody id="d-orders">
                        <tr><td colspan="6">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="owner-card owner-panel dashboard-attention-card">
            <div class="owner-panel-heading">
                <div>
                    <h2>Perlu Perhatian</h2>
                    <p>Hal yang memerlukan tindak lanjut Owner</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">inventory</span>
                <div>
                    <b>Permintaan pembelian bahan</b>
                    <p id="d-alert-pembelian">Memuat data...</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">event_busy</span>
                <div>
                    <b>Deadline mendekat</b>
                    <p id="d-alert-deadline">Memuat data...</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">receipt_long</span>
                <div>
                    <b>Invoice belum lunas</b>
                    <p id="d-alert-invoice">Memuat data...</p>
                </div>
            </div>
        </section>
    </section>

    {{-- PENGAJUAN PEMBELIAN FRONTEND --}}
    <section class="owner-card dashboard-purchase-card">
        <div class="owner-panel owner-panel-heading">
            <div>
                <h2>Pengajuan Pembelian Bahan</h2>
                <p>Pengajuan dari tim Produksi yang memerlukan keputusan Owner.</p>
            </div>
            <span class="owner-badge orange" id="d-purchase-count">0 Menunggu</span>
        </div>

        <div class="owner-table-wrap">
            <table class="owner-table dashboard-table" id="owner-purchase-table">
                <thead>
                    <tr>
                        <th>No. Pengajuan</th>
                        <th>Bahan</th>
                        <th>Jumlah</th>
                        <th>Pengaju</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi Owner</th>
                    </tr>
                </thead>
                <tbody id="d-purchase">
                    <tr><td colspan="7">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

</main>

{{-- SCRIPT BACKEND --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const $ = id => document.getElementById(id);

    const api = async (url, opt = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            ...opt
        });

        const json = await response.json().catch(() => ({}));

        if (!response.ok) {
            const firstError = json.errors
                ? Object.values(json.errors)[0]?.[0]
                : null;
            throw new Error(firstError || json.message || `Permintaan gagal (${response.status})`);
        }

        return json;
    };

    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]));

    const rupiah = value =>
        'Rp ' + Number(value || 0).toLocaleString('id-ID', {
            maximumFractionDigits: 0
        });

    const ringkas = value => {
        const n = Number(value || 0);
        if (Math.abs(n) >= 1e9)
            return 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
        if (Math.abs(n) >= 1e6)
            return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
        return rupiah(n);
    };

    const tanggal = value => {
        if (!value) return 'Belum ditentukan';
        const date = new Date(String(value).slice(0, 10) + 'T00:00:00');
        return isNaN(date)
            ? esc(value)
            : date.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
    };

    const pesan = (message, success = false) => {
        $('d-feedback').textContent = message;
        $('d-feedback').style.color = success ? '#27633b' : '#b42318';
    };

    const bulanIni = new Date().toLocaleDateString('en-CA').slice(0, 7);
    const namaBulan = new Date().toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric'
    });

    let bulan = bulanIni;

    $('d-periode').textContent = 'Periode: ' + namaBulan;
    $('d-bulan-label').textContent = namaBulan;

    const setBar = (id, value, total) => {
        $(id).style.width = (total > 0 ? Math.min(100, value / total * 100) : 0) + '%';
    };

    const lencana = order => {
        if (order.status_order === 'BARU') return ['orange', 'Menunggu verifikasi'];
        if (order.tahap_saat_ini === 'QC') return ['orange', 'Menunggu QC'];
        if (order.tahap_saat_ini === 'Packing') return ['green', 'Packing'];
        return ['blue', order.tahap_saat_ini || '-'];
    };

    const render = data => {
        bulan = data.bulan || bulan;
        const keuangan = data.keuangan || {};

        $('d-aktif').textContent = data.order_aktif ?? 0;
        $('d-produksi').textContent = data.dalam_produksi ?? 0;
        $('d-produksi2').textContent = data.dalam_produksi ?? 0;
        $('d-produksi-note').textContent =
            `${data.mendekati_deadline ?? 0} pesanan mendekati deadline`;

        $('d-pendapatan').textContent = ringkas(keuangan.pemasukan);
        $('d-pendapatan-note').textContent = keuangan.target
            ? `${(keuangan.pemasukan / keuangan.target * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })}% dari target ${ringkas(keuangan.target)}`
            : 'Target bulan ini belum diatur';

        $('d-stok').textContent = data.stok_perlu_perhatian ?? 0;
        $('d-stok-note').textContent =
            `${data.stok_menipis ?? 0} bahan penting menipis, ${data.stok_habis ?? 0} habis`;

        $('d-baru').textContent = data.pesanan_baru ?? 0;
        $('d-qc').textContent = data.menunggu_qc ?? 0;
        $('d-selesai').textContent = data.selesai ?? 0;

        const totalOperasional =
            (Number(data.pesanan_baru) || 0) +
            (Number(data.dalam_produksi) || 0) +
            (Number(data.menunggu_qc) || 0) +
            (Number(data.selesai) || 0);

        setBar('bar-baru', Number(data.pesanan_baru) || 0, totalOperasional);
        setBar('bar-produksi', Number(data.dalam_produksi) || 0, totalOperasional);
        setBar('bar-qc', Number(data.menunggu_qc) || 0, totalOperasional);
        setBar('bar-selesai', Number(data.selesai) || 0, totalOperasional);

        $('d-pemasukan').textContent = rupiah(keuangan.pemasukan);
        $('d-pengeluaran').textContent = rupiah(keuangan.pengeluaran);
        $('d-piutang').textContent = rupiah(keuangan.piutang);

        const maksimum = Math.max(
            Number(keuangan.pemasukan) || 0,
            Number(keuangan.pengeluaran) || 0,
            Number(keuangan.piutang) || 0,
            1
        );

        setBar('bar-pemasukan', Number(keuangan.pemasukan) || 0, maksimum);
        setBar('bar-pengeluaran', Number(keuangan.pengeluaran) || 0, maksimum);
        setBar('bar-piutang', Number(keuangan.piutang) || 0, maksimum);

        $('d-saldo').textContent = rupiah(keuangan.saldo_kas);
        $('d-saldo').style.color =
            Number(keuangan.saldo_kas) < 0 ? '#b42318' : '#247342';

        $('d-target-info').textContent = keuangan.target
            ? `Target pemasukan bulan ini: ${rupiah(keuangan.target)}`
            : 'Target bulan ini belum diatur.';

        $('d-alert-pembelian').textContent =
            `${data.perhatian?.pembelian_menunggu ?? 0} pengajuan bahan menunggu persetujuan.`;

        $('d-alert-deadline').textContent =
            `${data.perhatian?.deadline_dekat ?? 0} pesanan perlu dipantau penyelesaiannya.`;

        $('d-alert-invoice').textContent =
            `${data.perhatian?.invoice_belum_lunas ?? 0} invoice masih memiliki sisa pembayaran.`;

        $('d-orders').innerHTML = (data.order_terbaru || []).map(order => {
            const [color, status] = lencana(order);

            return `
                <tr>
                    <td class="owner-code">${esc(order.kode_order)}</td>
                    <td>
                        <strong>${esc(order.customer)}</strong>
                        <span class="owner-subtext">
                            ${esc(order.jenis_order)} · ${Number(order.jumlah || 0).toLocaleString('id-ID')} pcs
                        </span>
                    </td>
                    <td>${esc(order.nama_cs || order.pj_cs || '-')}</td>
                    <td>${tanggal(order.deadline)}</td>
                    <td><span class="owner-badge ${color}">${esc(status)}</span></td>
                    <td>${esc(order.pic || '-')}</td>
                </tr>
            `;
        }).join('') || '<tr><td colspan="6">Belum ada pesanan aktif.</td></tr>';

        const pengajuan = data.pengajuan_pembelian || [];
        $('d-purchase-count').textContent = `${pengajuan.length} Menunggu`;

        $('d-purchase').innerHTML = pengajuan.map(item => `
            <tr>
                <td class="owner-code">${esc(item.kode)}</td>
                <td>
                    ${(item.item || []).map(bahan =>
                        `<strong>${esc([bahan.nama, bahan.warna].filter(Boolean).join(' '))}</strong>`
                    ).join('<br>')}
                </td>
                <td>
                    ${(item.item || []).map(bahan =>
                        `${Number(bahan.jumlah || 0).toLocaleString('id-ID')} ${esc(bahan.satuan)}`
                    ).join('<br>')}
                </td>
                <td>${esc(item.pengaju || '-')}</td>
                <td>${esc(item.keterangan || item.supplier || '-')}</td>
                <td>
                    <span class="owner-badge orange" data-purchase-status>Menunggu</span>
                </td>
                <td class="dashboard-action-cell">
                    <button type="button" class="owner-btn-light"
                        data-aksi="setujui" data-id="${esc(item.id)}">Setujui</button>
                    <button type="button" class="owner-btn-light"
                        data-aksi="tolak" data-id="${esc(item.id)}">Tolak</button>
                </td>
            </tr>
        `).join('') || '<tr><td colspan="7">Tidak ada pengajuan yang menunggu.</td></tr>';
    };

    const muat = async () => {
        const response = await api('/api/owner/dashboard');
        render(response.data);
    };

    $('d-purchase').addEventListener('click', async event => {
        const button = event.target.closest('button[data-aksi]');
        if (!button) return;

        const aksi = button.dataset.aksi;
        const id = button.dataset.id;

        if (aksi === 'tolak' && !confirm('Tolak pengajuan ini?')) return;

        button.disabled = true;

        try {
            await api(`/api/pembelian/${id}/${aksi}`, { method: 'POST' });
            await muat();
            pesan(
                aksi === 'setujui' ? 'Pengajuan berhasil disetujui.' : 'Pengajuan berhasil ditolak.',
                true
            );
        } catch (error) {
            pesan(error.message);
            button.disabled = false;
        }
    });

    $('d-target-toggle').addEventListener('click', () => {
        const form = $('d-target-form');
        form.hidden = !form.hidden;
        if (!form.hidden) $('d-target-input').focus();
    });

    $('d-target-form').addEventListener('submit', async event => {
        event.preventDefault();

        try {
            await api('/api/owner/target', {
                method: 'PUT',
                body: JSON.stringify({
                    bulan,
                    target_pemasukan: Number($('d-target-input').value)
                })
            });

            $('d-target-form').hidden = true;
            await muat();
            pesan('Target bulan ini berhasil disimpan.', true);
        } catch (error) {
            pesan(error.message);
        }
    });

    muat().catch(error => pesan('Gagal memuat dashboard: ' + error.message));
});
</script>
@endsection
