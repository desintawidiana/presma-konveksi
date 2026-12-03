// Tombol "Salin Tautan Form Pelanggan" (Dashboard dan halaman Order CS).
// Tombol membawa alamat form publik di atribut data-salin-tautan; CS tinggal
// menempelkannya ke WhatsApp atau pesan lain untuk pelanggan.

const salin = async (teks) => {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(teks);
        return;
    }
    // Cadangan untuk alamat yang bukan HTTPS (selain localhost).
    const area = document.createElement('textarea');
    area.value = teks;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    const berhasil = document.execCommand('copy');
    area.remove();
    if (!berhasil) throw new Error('Gagal menyalin');
};

document.addEventListener('click', async (e) => {
    const tombol = e.target.closest('[data-salin-tautan]');
    if (!tombol) return;

    const label = tombol.querySelector('span:not(.material-symbols-outlined)');
    const awal = label ? label.textContent : '';
    const tampil = (teks) => {
        if (!label) return;
        label.textContent = teks;
        setTimeout(() => { label.textContent = awal; }, 2000);
    };

    try {
        await salin(tombol.dataset.salinTautan);
        tampil('Tautan disalin');
    } catch (err) {
        window.prompt('Salin tautan ini secara manual:', tombol.dataset.salinTautan);
    }
});
