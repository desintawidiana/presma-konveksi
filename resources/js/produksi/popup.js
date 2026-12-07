// Popup hasil aksi (sukses/gagal) untuk halaman Produksi.
// Dipakai lewat window.produksiPopup(ok, judul, teks). Pakai gaya inline agar tidak bergantung pada CSS lain.
(function () {
    window.produksiPopup = function (ok, judul, teks) {
        document.getElementById('produksi-popup')?.remove();
        const warna = ok ? '#27633b' : '#b42318';

        const lapisan = document.createElement('div');
        lapisan.id = 'produksi-popup';
        lapisan.setAttribute('role', 'alertdialog');
        lapisan.setAttribute('aria-modal', 'true');
        lapisan.style.cssText = 'position:fixed;inset:0;z-index:2000;display:grid;place-items:center;padding:16px;background:rgba(24,18,18,.5)';

        const kotak = document.createElement('div');
        kotak.style.cssText = 'background:#fff;border-radius:14px;max-width:420px;width:100%;padding:24px;text-align:center;box-shadow:0 18px 60px rgba(0,0,0,.25)';

        const ikon = document.createElement('span');
        ikon.className = 'material-symbols-outlined';
        ikon.textContent = ok ? 'check_circle' : 'error';
        ikon.style.cssText = `font-size:52px;color:${warna}`;

        const judulEl = document.createElement('h2');
        judulEl.textContent = judul;
        judulEl.style.cssText = 'margin:6px 0;font-size:18px;font-weight:700;color:#231f20';

        const teksEl = document.createElement('p');
        teksEl.textContent = teks;
        teksEl.style.cssText = 'margin:0 0 18px;font-size:14px;line-height:1.5;color:#5c5252;white-space:pre-line';

        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.textContent = 'OK';
        tombol.style.cssText = `background:${warna};color:#fff;border:0;border-radius:8px;padding:9px 28px;font-weight:700;cursor:pointer`;

        const tutup = () => { lapisan.remove(); document.removeEventListener('keydown', tombolKeyboard); };
        const tombolKeyboard = (e) => { if (e.key === 'Escape' || e.key === 'Enter') tutup(); };
        tombol.addEventListener('click', tutup);
        lapisan.addEventListener('click', (e) => { if (e.target === lapisan) tutup(); });
        document.addEventListener('keydown', tombolKeyboard);

        kotak.append(ikon, judulEl, teksEl, tombol);
        lapisan.append(kotak);
        document.body.append(lapisan);
        tombol.focus();
    };
})();
