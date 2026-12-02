// Halaman Keuangan & Arus Kas Owner: data dari /api/owner/keuangan.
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
    const rupiah = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const ringkas = n => {
        n = Number(n || 0);
        const a = Math.abs(n);
        if (a >= 1e9) return 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' M';
        if (a >= 1e6) return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' jt';
        return rupiah(n);
    };
    const tgl = d => {
        const x = new Date(String(d).slice(0, 10) + 'T00:00:00');
        return isNaN(x) ? esc(d) : x.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    const hariIni = new Date().toLocaleDateString('en-CA');
    const p = $('finance-period'), r = $('finance-range'), svg = $('finance-chart');
    p.value = hariIni.slice(0, 7);

    const pesan = (t, ok) => {
        const el = $('k-feedback');
        el.textContent = t;
        el.style.color = ok ? '#27633b' : '#b42318';
    };

    const gambar = (arus, bulanAkhir) => {
        const n = arus.length;
        const fmt = v => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(v);
        const bulan = arus.map(a => ({ m: new Date(a.bulan + '-01T12:00:00'), a: a.masuk / 1e6, b: a.keluar / 1e6 }));
        const max = (Math.max(...bulan.map(v => Math.max(v.a, v.b)), 0) || 1) * 1.2;
        const x = i => 65 + i * 860 / Math.max(1, n - 1);
        const y = v => 270 - v / max * 220;
        let h = '';
        for (let j = 0; j <= 4; j++) {
            const v = max * j / 4, yy = y(v);
            h += `<line x1="65" x2="925" y1="${yy}" y2="${yy}" stroke="#e5e7eb"/><text x="55" y="${yy + 4}" text-anchor="end" fill="#777">${fmt(v)}</text>`;
        }
        bulan.forEach((v, i) => {
            h += `<text x="${x(i)}" y="295" text-anchor="middle" fill="#666">${v.m.toLocaleDateString('id-ID', { month: 'short', year: '2-digit' })}</text>`;
        });
        [['a', '#247342', '+'], ['b', '#a31b1b', '−']].forEach(([key, color, sign]) => {
            h += `<polyline fill="none" stroke="${color}" stroke-width="3" stroke-linejoin="round" points="${bulan.map((v, i) => x(i) + ',' + y(v[key])).join(' ')}"/>`;
            bulan.forEach((v, i) => {
                const xx = x(i), yy = y(v[key]);
                h += `<circle cx="${xx}" cy="${yy}" r="4.5" fill="${color}" stroke="white" stroke-width="2"><title>${sign} Rp ${fmt(v[key])} juta</title></circle><text x="${xx}" y="${yy - 10}" text-anchor="middle" fill="${color}" font-weight="600" font-size="11">${sign}${fmt(v[key])}</text>`;
            });
        });
        svg.innerHTML = h;
        $('finance-caption').textContent =
            bulan[0].m.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) + ' – ' +
            new Date(bulanAkhir + '-01T12:00:00').toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) + ' · Rp juta';
    };

    const warnaStatus = s => s === 'Menunggu' ? 'orange' : s === 'Order dibatalkan' ? 'red' : 'green';

    const render = j => {
        const s = j.ringkasan;
        const namaBulan = new Date(s.bulan + '-01T12:00:00').toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        $('k-pemasukan').textContent = ringkas(s.pemasukan);
        $('k-pemasukan-note').textContent = `Order lunas & selesai · kas masuk ${ringkas(s.uang_diterima)}`;
        $('k-pengeluaran').textContent = ringkas(s.pengeluaran);
        $('k-bulan-note').textContent = namaBulan;
        $('k-saldo').textContent = ringkas(s.saldo_kas);
        $('k-saldo-note').innerHTML = `<span class="owner-badge ${s.saldo_kas < 0 ? 'red' : 'green'}" style="font-size:10px">${s.saldo_kas < 0 ? 'Negatif' : 'Positif'}</span> uang diterima − pengeluaran`;
        $('k-piutang').textContent = ringkas(s.piutang);
        $('k-piutang-note').textContent = `${s.invoice_belum_lunas} invoice belum lunas`;

        gambar(j.arus_kas, s.bulan);

        $('k-rows').innerHTML = j.transaksi.map(t => {
            const tanda = t.state === 'masuk' ? '+ ' : t.state === 'keluar' ? '− ' : '';
            const warna = t.state === 'masuk' ? 'color:#247342;font-weight:700' : t.state === 'keluar' ? 'color:#a31b1b;font-weight:700' : '';
            return `<tr data-state="${esc(t.state)}"><td>${tgl(t.tanggal)}</td><td><strong>${esc(t.keterangan)}</strong></td><td>${esc(t.referensi)}</td><td>${esc(t.kategori)}</td><td>${esc(t.metode)}</td><td style="${warna}">${tanda}${rupiah(t.jumlah)}</td><td><span class="owner-badge ${warnaStatus(t.status)}">${esc(t.status)}</span></td></tr>`;
        }).join('') || '<tr><td colspan="7">Belum ada transaksi tercatat.</td></tr>';
        $('owner-table-count').textContent = `Menampilkan ${j.transaksi.length} transaksi`;

        $('finance-kategori').innerHTML = j.kategori
            .map(k => `<option value="${esc(k)}">${esc(k.charAt(0) + k.slice(1).toLowerCase())}</option>`).join('');
    };

    const muat = async () => {
        if (!p.value) return;
        render(await api(`/api/owner/keuangan?bulan=${p.value}&rentang=${r.value}`));
    };
    p.onchange = () => muat().catch(e => pesan(e.message, false));
    r.onchange = p.onchange;

    document.querySelector('[data-open-modal="finance-modal"]').addEventListener('click', () => {
        $('finance-form').elements.tanggal.value = hariIni;
        $('finance-modal-msg').textContent = '';
    });

    $('finance-form').addEventListener('submit', async e => {
        e.preventDefault();
        const form = e.currentTarget, btn = form.querySelector('button[type=submit]');
        const d = Object.fromEntries(new FormData(form));
        btn.disabled = true;
        try {
            await api('/api/owner/pengeluaran', {
                method: 'POST',
                body: JSON.stringify({ tanggal: d.tanggal, kategori: d.kategori, jumlah: Number(d.jumlah), keterangan: d.keterangan.trim() })
            });
            form.reset();
            $('finance-modal').classList.remove('open');
            await muat();
            pesan('Pengeluaran tersimpan dan sudah masuk ke laporan.', true);
        } catch (err) {
            const m = $('finance-modal-msg');
            m.textContent = err.message;
            m.style.color = '#b42318';
        } finally {
            btn.disabled = false;
        }
    });

    muat().catch(err => {
        $('k-rows').innerHTML = `<tr><td colspan="7">Gagal memuat data: ${esc(err.message)}</td></tr>`;
    });
});
