@extends('layout.owner')

@section('title', 'Dashboard Owner | Presma Operations')

@section('content')
<main class="owner-main owner-dashboard-page">

    {{-- HEADER --}}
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

    {{-- STATISTIK UTAMA --}}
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
            <small id="d-produksi-note">&nbsp;</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Pemasukan Bulan Ini
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>
            <strong id="d-pendapatan">-</strong>
            <small id="d-pendapatan-note">&nbsp;</small>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">
                Stok Perlu Perhatian
                <span class="owner-metric-icon">
                    <span class="material-symbols-outlined">inventory_2</span>
                </span>
            </div>
            <strong id="d-stok">-</strong>
            <small id="d-stok-note">&nbsp;</small>
        </article>
    </section>

    {{-- RINGKASAN OPERASIONAL DAN KEUANGAN --}}
    <section class="dashboard-middle-grid">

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
                        <span id="t-baru" style="width:0%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Dalam Produksi</small>
                        <strong id="d-produksi2">-</strong>
                    </div>
                    <span class="owner-badge blue">Berjalan</span>
                    <div class="dashboard-status-track blue-track">
                        <span id="t-produksi" style="width:0%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Menunggu QC</small>
                        <strong id="d-qc">-</strong>
                    </div>
                    <span class="owner-badge orange">Perlu diperiksa</span>
                    <div class="dashboard-status-track orange-track">
                        <span id="t-qc" style="width:0%"></span>
                    </div>
                </div>

                <div class="dashboard-status-item">
                    <div>
                        <small>Selesai</small>
                        <strong id="d-selesai">-</strong>
                    </div>
                    <span class="owner-badge green">Siap / terkirim</span>
                    <div class="dashboard-status-track green-track">
                        <span id="t-selesai" style="width:0%"></span>
                    </div>
                </div>
            </div>
        </section>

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
                        <span>Pemasukan (order lunas &amp; selesai)</span>
                        <b id="d-pemasukan">-</b>
                    </div>
                    <div class="owner-progress"><span id="bar-pemasukan" style="width:0%"></span></div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Uang Diterima (kas)</span>
                        <b id="d-diterima">-</b>
                    </div>
                    <div class="owner-progress"><span id="bar-diterima" style="width:0%"></span></div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Pengeluaran</span>
                        <b id="d-pengeluaran">-</b>
                    </div>
                    <div class="owner-progress"><span id="bar-pengeluaran" style="width:0%"></span></div>
                </div>

                <div class="owner-stat-row">
                    <div>
                        <span>Piutang Berjalan</span>
                        <b id="d-piutang">-</b>
                    </div>
                    <div class="owner-progress"><span id="bar-piutang" style="width:0%"></span></div>
                </div>
            </div>

            <div class="owner-note dashboard-net-income">
                Saldo kas bulan ini (uang diterima − pengeluaran):
                <b id="d-saldo">-</b>
            </div>

            <div style="margin-top:12px;font-size:11px">
                <span id="d-target-info">Target bulan ini belum diatur.</span>
                <button type="button" class="owner-btn-light" id="d-target-toggle" style="margin-left:6px">Atur target</button>
                <form id="d-target-form" hidden style="margin-top:8px">
                    <div style="display:flex;gap:6px;align-items:center">
                        <input type="number" min="0" step="1000" id="d-target-input"
                               placeholder="Target pemasukan (Rp)" required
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
                    <h2>Order Terbaru & Perlu Perhatian</h2>
                    <p>Monitoring pesanan aktif dengan deadline terdekat</p>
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
                    <p id="d-alert-pembelian">-</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">event_busy</span>
                <div>
                    <b>Deadline mendekat</b>
                    <p id="d-alert-deadline">-</p>
                </div>
            </div>

            <div class="owner-alert-item">
                <span class="material-symbols-outlined">receipt_long</span>
                <div>
                    <b>Invoice belum lunas</b>
                    <p id="d-alert-invoice">-</p>
                </div>
            </div>
        </section>

    </section>

    {{-- PENGAJUAN PEMBELIAN --}}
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
                        <th>Total</th>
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

<script>
document.addEventListener('DOMContentLoaded', () => {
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
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = n => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const rupiah = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const ringkas = n => {
        n = Number(n || 0);
        const a = Math.abs(n);
        if (a >= 1e9) return 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
        if (a >= 1e6) return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
        return rupiah(n);
    };
    const tgl = d => {
        if (!d) return 'Belum ditentukan';
        const x = new Date(String(d).slice(0, 10) + 'T00:00:00');
        return isNaN(x) ? esc(d) : x.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };
    const pesan = (t, ok) => {
        const el = $('d-feedback');
        el.textContent = t;
        el.style.color = ok ? '#27633b' : '#b42318';
    };

    const namaBulan = new Date().toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
    $('d-periode').textContent = 'Periode: ' + namaBulan;
    $('d-bulan-label').textContent = namaBulan;
    let bulan = new Date().toLocaleDateString('en-CA').slice(0, 7);

    const lencana = o =>
        o.status_order === 'BARU' ? ['orange', 'Menunggu verifikasi']
        : o.tahap_saat_ini === 'QC' ? ['orange', 'Menunggu QC']
        : o.tahap_saat_ini === 'Packing' ? ['green', 'Packing']
        : ['blue', o.tahap_saat_ini];

    const render = d => {
        bulan = d.bulan || bulan;
        const k = d.keuangan;

        $('d-aktif').textContent = d.order_aktif;
        $('d-produksi').textContent = d.dalam_produksi;
        $('d-produksi2').textContent = d.dalam_produksi;
        $('d-produksi-note').textContent = `${d.mendekati_deadline} pesanan mendekati deadline`;
        $('d-pendapatan').textContent = ringkas(k.pemasukan);
        $('d-pendapatan-note').textContent =
            (k.target
                ? `${(k.pemasukan / k.target * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 })}% dari target ${ringkas(k.target)}`
                : 'Target bulan ini belum diatur')
            + ` · kas masuk ${ringkas(k.uang_diterima)}`;
        $('d-stok').textContent = d.stok_perlu_perhatian;
        $('d-stok-note').textContent = `${d.stok_menipis} bahan penting menipis, ${d.stok_habis} habis`;

        $('d-baru').textContent = d.pesanan_baru;
        $('d-qc').textContent = d.menunggu_qc;
        $('d-selesai').textContent = d.selesai;
        const totalStatus = Math.max(d.pesanan_baru + d.dalam_produksi + d.menunggu_qc + d.selesai, 1);
        [['baru', d.pesanan_baru], ['produksi', d.dalam_produksi], ['qc', d.menunggu_qc], ['selesai', d.selesai]]
            .forEach(([id, v]) => { $('t-' + id).style.width = (v / totalStatus * 100) + '%'; });

        $('d-pemasukan').textContent = rupiah(k.pemasukan);
        $('d-diterima').textContent = rupiah(k.uang_diterima);
        $('d-pengeluaran').textContent = rupiah(k.pengeluaran);
        $('d-piutang').textContent = rupiah(k.piutang);
        const maks = Math.max(k.pemasukan, k.uang_diterima, k.pengeluaran, k.piutang, 1);
        [['pemasukan', k.pemasukan], ['diterima', k.uang_diterima], ['pengeluaran', k.pengeluaran], ['piutang', k.piutang]]
            .forEach(([id, v]) => { $('bar-' + id).style.width = (v / maks * 100) + '%'; });
        $('d-saldo').textContent = rupiah(k.saldo_kas);
        $('d-saldo').style.color = k.saldo_kas < 0 ? '#b42318' : '#247342';
        $('d-target-info').textContent = k.target
            ? `Target pemasukan bulan ini: ${rupiah(k.target)}`
            : 'Target bulan ini belum diatur.';

        $('d-alert-pembelian').textContent = `${d.perhatian.pembelian_menunggu} pengajuan bahan menunggu persetujuan.`;
        $('d-alert-deadline').textContent = `${d.perhatian.deadline_dekat} pesanan perlu dipantau penyelesaiannya.`;
        $('d-alert-invoice').textContent = `${d.perhatian.invoice_belum_lunas} invoice masih memiliki sisa pembayaran.`;

        $('d-orders').innerHTML = d.order_terbaru.map(o => {
            const [kls, teks] = lencana(o);
            return `<tr>
                <td class="owner-code">${esc(o.kode_order)}</td>
                <td><strong>${esc(o.customer)}</strong><span class="owner-subtext">${esc(o.jenis_order)} · ${fmt(o.jumlah)} pcs${o.instansi ? ' · ' + esc(o.instansi) : ''}</span></td>
                <td>${o.pj_cs ? esc(o.pj_cs) : '<span class="owner-subtext">Belum diverifikasi</span>'}</td>
                <td>${tgl(o.deadline)}</td>
                <td><span class="owner-badge ${kls}">${esc(teks)}</span></td>
                <td>${esc(o.pic || '-')}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="6">Belum ada pesanan aktif.</td></tr>';

        const pb = d.pengajuan_pembelian;
        $('d-purchase-count').textContent = `${pb.length} Menunggu`;
        $('d-purchase').innerHTML = pb.map(p => `<tr>
            <td class="owner-code">${esc(p.kode)}</td>
            <td>${p.item.map(i => `<strong>${esc([i.nama, i.warna].filter(Boolean).join(' '))}</strong>`).join('<br>')}</td>
            <td>${p.item.map(i => `${fmt(i.jumlah)} ${esc(i.satuan)}`).join('<br>')}</td>
            <td>${esc(p.pengaju || '-')}</td>
            <td>${esc(p.keterangan || p.supplier || '-')}</td>
            <td>${rupiah(p.total)}</td>
            <td class="dashboard-action-cell">
                <button type="button" class="owner-btn-light" data-aksi="setujui" data-id="${p.id}">Setujui</button>
                <button type="button" class="owner-btn-light" data-aksi="tolak" data-id="${p.id}">Tolak</button>
            </td>
        </tr>`).join('') || '<tr><td colspan="7">Tidak ada pengajuan yang menunggu.</td></tr>';
    };

    const muat = async () => { render((await api('/api/owner/dashboard')).data); };

    $('d-purchase').addEventListener('click', async e => {
        const b = e.target.closest('button[data-aksi]');
        if (!b) return;
        const aksi = b.dataset.aksi, id = b.dataset.id;
        if (aksi === 'tolak' && !confirm('Tolak pengajuan ini? Keputusan penolakan bersifat final.')) return;
        b.disabled = true;
        try {
            await api(`/api/pembelian/${id}/${aksi}`, { method: 'POST' });
            await muat();
            pesan(aksi === 'setujui'
                ? 'Pengajuan disetujui. Produksi sekarang bisa mencatat penerimaan barang.'
                : 'Pengajuan ditolak.', true);
        } catch (err) {
            pesan(err.message, false);
            b.disabled = false;
        }
    });

    $('d-target-toggle').addEventListener('click', () => {
        const f = $('d-target-form');
        f.hidden = !f.hidden;
        if (!f.hidden) $('d-target-input').focus();
    });
    $('d-target-form').addEventListener('submit', async e => {
        e.preventDefault();
        try {
            await api('/api/owner/target', {
                method: 'PUT',
                body: JSON.stringify({ bulan, target_pemasukan: Number($('d-target-input').value) })
            });
            $('d-target-form').hidden = true;
            await muat();
            pesan('Target bulan ini tersimpan.', true);
        } catch (err) {
            pesan(err.message, false);
        }
    });

    muat().catch(err => pesan('Gagal memuat dashboard: ' + err.message, false));
});
</script>
@endsection
