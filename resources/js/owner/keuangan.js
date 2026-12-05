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

    // Pemetaan tahap produksi -> bahan yang dipakai di tahap itu (sama dengan halaman Inventaris).
    // kata: null berarti semua bahan tampil di tahap tersebut.
    const TAHAP_BAHAN = [
        { nama: 'Persiapan/Pembelian Bahan', kata: null },
        { nama: 'Cutting', kata: ['kain'] },
        { nama: 'Jahit/Bordir/Sablon', kata: ['kain', 'benang', 'aksesori', 'resleting', 'kancing', 'label', 'tinta'] },
        { nama: 'Finishing', kata: ['benang', 'aksesori', 'label', 'kancing'] },
        { nama: 'QC', kata: ['plastik'] },
        { nama: 'Packing', kata: ['packing', 'plastik', 'kardus', 'box', 'lakban'] }
    ];
    const KATEGORI_PEMBELIAN = ['PRODUKSI', 'VENDOR']; // kategori yang menampilkan detail pembelian bahan
    const MAKS_FOTO = 5 * 1024 * 1024;
    let daftarBahan = null; // dimuat sekali dari /api/owner/inventaris

    const bahanCocokTahap = (b, tahap) => {
        const t = TAHAP_BAHAN.find(x => x.nama === tahap);
        if (!t || !t.kata) return true;
        const teks = `${b.jenis_bahan || ''} ${b.nama || ''}`.toLowerCase();
        return t.kata.some(k => teks.includes(k));
    };

    // Alamat foto bukti: jalur relatif dari database dilayani lewat /storage.
    const urlBukti = path => {
        if (!path) return '';
        const p = String(path);
        if (/^(https?:)?\/\//.test(p) || p.startsWith('/')) return p;
        return '/storage/' + p.replace(/^storage\//, '');
    };
    const sel = t => t.bukti || t.bukti_bayar || t.bukti_url || t.struk || '';
    const buktiHtml = t => {
        const u = urlBukti(sel(t));
        if (!u) return '<span class="finance-proof-empty">—</span>';
        const pdf = /\.pdf($|\?)/i.test(u);
        return `<a class="finance-proof" href="${esc(u)}" target="_blank" rel="noopener" title="Lihat bukti">${pdf
            ? '<span class="material-symbols-outlined" aria-hidden="true">picture_as_pdf</span>'
            : `<img src="${esc(u)}" alt="Bukti ${esc(t.keterangan)}" loading="lazy">`}</a>`;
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
            return `<tr data-state="${esc(t.state)}"><td>${tgl(t.tanggal)}</td><td><strong>${esc(t.keterangan)}</strong></td><td>${esc(t.referensi)}</td><td>${esc(t.kategori)}</td><td>${esc(t.metode)}</td><td style="${warna}">${tanda}${rupiah(t.jumlah)}</td><td class="finance-proof-cell">${buktiHtml(t)}</td><td><span class="owner-badge ${warnaStatus(t.status)}">${esc(t.status)}</span></td></tr>`;
        }).join('') || '<tr><td colspan="8">Belum ada transaksi tercatat.</td></tr>';
        $('owner-table-count').textContent = `Menampilkan ${j.transaksi.length} transaksi`;

        const labelKategori = { PRODUKSI: 'Pembelian Bahan', VENDOR: 'Vendor', OPERASIONAL: 'Operasional (bensin/ongkos)', GAJI: 'Tenaga Bantuan', LAINNYA: 'Lainnya' };
        const daftarKategori = Array.isArray(j.kategori) && j.kategori.length ? j.kategori : Object.keys(labelKategori);
        const kategoriAktif = $('finance-kategori').value;
        $('finance-kategori').innerHTML = daftarKategori
            .map(k => `<option value="${esc(k)}">${esc(labelKategori[k] || k)}</option>`).join('');
        if (daftarKategori.includes(kategoriAktif)) $('finance-kategori').value = kategoriAktif;
    };

    const muat = async () => {
        if (!p.value) return;
        render(await api(`/api/owner/keuangan?bulan=${p.value}&rentang=${r.value}`));
    };
    p.onchange = () => muat().catch(e => pesan(e.message, false));
    r.onchange = p.onchange;

    // ----- form catat pengeluaran -----
    const form = $('finance-form');
    const msg = $('finance-modal-msg');
    const fileInput = $('finance-bukti');
    const preview = $('finance-preview');
    const previewImg = $('finance-preview-img');
    let previewUrl = '';

    const hapusFoto = () => {
        fileInput.value = '';
        preview.hidden = true;
        if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = ''; }
        previewImg.removeAttribute('src');
    };
    fileInput.addEventListener('change', () => {
        const f = fileInput.files[0];
        if (!f) { hapusFoto(); return; }
        if (!f.type.startsWith('image/')) { hapusFoto(); tampilPesan('File harus berupa gambar (JPG atau PNG).'); return; }
        if (f.size > MAKS_FOTO) { hapusFoto(); tampilPesan('Ukuran foto maksimal 5 MB.'); return; }
        tampilPesan('');
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(f);
        previewImg.src = previewUrl;
        preview.hidden = false;
    });
    $('finance-preview-clear').addEventListener('click', hapusFoto);

    function tampilPesan(t, ok = false) {
        msg.textContent = t;
        msg.style.color = ok ? '#27633b' : '#b42318';
    }

    // Tahap produksi -> daftar bahan yang sesuai (+ pilihan bahan lain).
    const isiTahap = () => {
        $('finance-tahap').innerHTML = '<option value="">Semua tahap</option>'
            + TAHAP_BAHAN.map(t => `<option value="${esc(t.nama)}">${esc(t.nama)}</option>`).join('');
    };
    const isiBahan = () => {
        const tahap = $('finance-tahap').value;
        const bahan = (daftarBahan || []).filter(b => !tahap || bahanCocokTahap(b, tahap));
        $('finance-bahan').innerHTML = '<option value="">Pilih bahan</option>'
            + bahan.map(b => {
                const nama = [b.nama, b.warna].filter(Boolean).join(' ');
                return `<option value="${esc(b.nama)}" data-satuan="${esc(b.satuan)}">${esc(nama)}</option>`;
            }).join('')
            + '<option value="__lain">Bahan lain (ketik manual)…</option>';
        aturBahanLain();
    };
    const aturBahanLain = () => {
        const lain = $('finance-bahan').value === '__lain';
        $('finance-bahan-lain-wrap').hidden = !lain;
        if (!lain) $('finance-bahan-lain').value = '';
        const opt = $('finance-bahan').selectedOptions[0];
        if (opt?.dataset.satuan) $('finance-satuan').value = opt.dataset.satuan;
    };
    const aturPembelian = () => {
        $('finance-purchase').hidden = !KATEGORI_PEMBELIAN.includes($('finance-kategori').value);
    };
    $('finance-tahap').addEventListener('change', isiBahan);
    $('finance-bahan').addEventListener('change', aturBahanLain);
    $('finance-kategori').addEventListener('change', aturPembelian);

    // Daftar bahan dan supplier dimuat sekali; bila gagal, pembelian tetap bisa dicatat dengan bahan manual.
    const muatPilihan = async () => {
        if (daftarBahan) return;
        try {
            const inv = await api('/api/owner/inventaris');
            daftarBahan = Array.isArray(inv.bahan) ? inv.bahan : [];
        } catch (e) {
            daftarBahan = [];
        }
        try {
            const opsi = await api('/api/pembelian/opsi');
            $('finance-supplier-list').innerHTML = (opsi.supplier || [])
                .map(s => `<option value="${esc(s.nama)}"></option>`).join('');
        } catch (e) { /* supplier boleh diketik manual */ }
        isiBahan();
    };

    document.querySelector('[data-open-modal="finance-modal"]').addEventListener('click', () => {
        form.reset();
        hapusFoto();
        form.elements.tanggal.value = hariIni;
        tampilPesan('');
        isiTahap();
        isiBahan();
        aturPembelian();
        muatPilihan();
    });

    // Rincian pembelian digabung ke keterangan agar tetap tersimpan di database tanpa mengubah struktur tabel.
    const susunKeterangan = d => {
        const bagian = [d.keterangan.trim()];
        if (KATEGORI_PEMBELIAN.includes(d.kategori)) {
            const nama = d.bahan === '__lain' ? (d.bahan_lain || '').trim() : d.bahan;
            if (nama) bagian.push(`Bahan: ${nama}${d.qty ? ` (${d.qty} ${d.satuan})` : ''}`);
            if (d.tahap) bagian.push(`Tahap: ${d.tahap}`);
            if (d.supplier?.trim()) bagian.push(`Supplier: ${d.supplier.trim()}`);
        }
        if (d.metode) bagian.push(`Bayar: ${d.metode}`);
        return bagian.join(' | ').slice(0, 255);
    };

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const btn = $('finance-submit');
        const d = Object.fromEntries(new FormData(form));
        if (!d.tanggal || !d.kategori || !(Number(d.jumlah) > 0) || !(d.keterangan || '').trim()) {
            tampilPesan('Tanggal, kategori, total, dan keterangan wajib diisi.');
            return;
        }
        if (d.bahan === '__lain' && !(d.bahan_lain || '').trim()) {
            tampilPesan('Isi nama bahan lain atau pilih bahan dari daftar.');
            return;
        }
        const keterangan = susunKeterangan(d);
        const foto = fileInput.files[0];

        btn.disabled = true;
        try {
            if (foto) {
                // Dengan foto: kirim sebagai multipart (field "bukti").
                const fd = new FormData();
                fd.append('tanggal', d.tanggal);
                fd.append('kategori', d.kategori);
                fd.append('jumlah', String(Number(d.jumlah)));
                fd.append('keterangan', keterangan);
                if (d.metode) fd.append('metode', d.metode);
                if (d.supplier) fd.append('supplier', d.supplier.trim());
                fd.append('bukti', foto);
                const r = await fetch('/api/owner/pengeluaran', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: fd
                });
                const j = await r.json().catch(() => ({}));
                if (!r.ok) {
                    const first = j.errors ? Object.values(j.errors)[0]?.[0] : null;
                    throw new Error(first || j.message || `Permintaan gagal (${r.status})`);
                }
            } else {
                await api('/api/owner/pengeluaran', {
                    method: 'POST',
                    body: JSON.stringify({ tanggal: d.tanggal, kategori: d.kategori, jumlah: Number(d.jumlah), keterangan })
                });
            }
            form.reset();
            hapusFoto();
            $('finance-modal').classList.remove('open');
            await muat();
            pesan('Pengeluaran tersimpan dan sudah masuk ke laporan.', true);
        } catch (err) {
            tampilPesan(err.message);
        } finally {
            btn.disabled = false;
        }
    });

    // Foto bukti yang gagal dimuat diganti ikon agar tabel tetap rapi.
    $('k-rows').addEventListener('error', ev => {
        const img = ev.target;
        if (img.tagName !== 'IMG') return;
        img.replaceWith(Object.assign(document.createElement('span'), {
            className: 'material-symbols-outlined', textContent: 'broken_image', title: 'Foto tidak dapat dimuat'
        }));
    }, true);

    muat().catch(err => {
        $('k-rows').innerHTML = `<tr><td colspan="8">Gagal memuat data: ${esc(err.message)}</td></tr>`;
    });
});
