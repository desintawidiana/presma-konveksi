// Halaman Manajemen Karyawan Owner: data dari /api/owner/karyawan.
document.addEventListener('DOMContentLoaded', () => {
    const $ = id => document.getElementById(id);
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

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[c]));

    const formatDate = d => {
        if (!d) return '-';
        const x = new Date(String(d).slice(0, 10) + 'T00:00:00');
        return isNaN(x) ? '-' : x.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
    };

    const msg = (t, ok) => {
        const el = $('employee-msg');
        el.textContent = t;
        el.style.color = ok ? '#27633b' : '#b42318';
    };

    const rows = $('employee-rows');
    const modal = $('employee-modal');
    const form = $('employee-form');
    const error = $('employee-error');
    const resetModal = $('reset-modal');
    const resetForm = $('reset-form');
    const resetMsg = $('reset-msg');

    const svg = p => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
    const IKON = {
        toggle: aktif => svg(`<rect x="2" y="6" width="20" height="12" rx="6"/><circle cx="${aktif ? '16' : '8'}" cy="12" r="3"/>`),
        reset: svg('<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3 21 2"/><path d="M17 6l3 3"/>'),
        hapus: svg('<path d="M3 6h18M9 6V4h6v2"/><path d="M5 6l1 14h12l1-14"/><path d="M10 10v6m4-6v6"/>')
    };

    let akun = [];

    const render = j => {
        akun = j.data;
        $('employee-total').textContent = j.ringkasan.total;
        $('employee-cs').textContent = j.ringkasan.cs;
        $('employee-produksi').textContent = j.ringkasan.produksi;
        $('employee-nonaktif').textContent = j.ringkasan.nonaktif;
        $('employee-count').textContent = `Menampilkan ${akun.length} akun`;

        if (akun.length === 0) {
            rows.innerHTML = '<tr><td colspan="7" class="owner-empty">Belum ada data karyawan.</td></tr>';
            return;
        }

        rows.innerHTML = akun.map(a => {
            const isOwner = String(a.peran).split(',').includes('OWNER');
            const aktif = Number(a.aktif) === 1;
            const aksi = isOwner
                ? '<span class="owner-muted">Akun utama</span>'
                : `
                    <button type="button" class="employee-action-icon" data-aksi="status" data-id="${a.id}"
                        title="${aktif ? 'Nonaktifkan' : 'Aktifkan'} akun"
                        aria-label="${aktif ? 'Nonaktifkan' : 'Aktifkan'} akun ${esc(a.nama)}">${IKON.toggle(aktif)}</button>
                    <button type="button" class="employee-action-icon" data-aksi="reset" data-id="${a.id}"
                        title="Reset password" aria-label="Reset password ${esc(a.nama)}">${IKON.reset}</button>
                    <button type="button" class="employee-action-icon employee-delete" data-aksi="hapus" data-id="${a.id}"
                        title="Hapus akun" aria-label="Hapus akun ${esc(a.nama)}">${IKON.hapus}</button>`;
            return `<tr>
                <td>${esc(a.nama)}</td>
                <td>${esc(a.username)}</td>
                <td>${esc(a.peran)}</td>
                <td>${esc(a.no_telepon || '-')}</td>
                <td>${formatDate(a.dibuat_pada)}</td>
                <td><span class="employee-status ${aktif ? 'is-active' : 'is-inactive'}">${aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                <td><div class="employee-actions">${aksi}</div></td>
            </tr>`;
        }).join('');
    };

    const muat = async () => render(await api('/api/owner/karyawan'));

    // ----- dialog buat akun -----
    const showError = m => { error.textContent = m; error.hidden = false; };
    const clearError = () => { error.textContent = ''; error.hidden = true; };
    const openModal = () => { clearError(); form.reset(); modal.showModal(); };
    const closeModal = () => { modal.close(); clearError(); form.reset(); };

    $('employee-open-modal')?.addEventListener('click', openModal);
    $('employee-close-modal')?.addEventListener('click', closeModal);
    $('employee-cancel')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', e => { if (e.target === modal) closeModal(); });

    // ----- dialog reset password -----
    let targetReset = null;
    const closeReset = () => { resetModal.close(); resetMsg.hidden = true; resetMsg.textContent = ''; resetForm.reset(); targetReset = null; };
    $('reset-close')?.addEventListener('click', closeReset);
    $('reset-cancel')?.addEventListener('click', closeReset);
    resetModal?.addEventListener('click', e => { if (e.target === resetModal) closeReset(); });

    document.querySelectorAll('[data-password-target]').forEach(button => {
        button.addEventListener('click', () => {
            const target = $(button.dataset.passwordTarget);
            if (target) target.type = target.type === 'password' ? 'text' : 'password';
        });
    });

    form?.addEventListener('submit', async e => {
        e.preventDefault();
        clearError();
        const d = Object.fromEntries(new FormData(form));
        const btn = form.querySelector('button[type=submit]');

        if (d.password !== d.password_confirmation) {
            showError('Konfirmasi password tidak sesuai.');
            return;
        }

        btn.disabled = true;
        try {
            await api('/api/owner/karyawan', {
                method: 'POST',
                body: JSON.stringify({
                    nama: d.nama.trim(),
                    username: d.username.trim(),
                    no_telepon: d.no_telepon?.trim() || null,
                    peran: d.peran,
                    password: d.password,
                    password_confirmation: d.password_confirmation
                })
            });
            closeModal();
            await muat();
            msg('Akun berhasil dibuat dan bisa langsung dipakai login.', true);
        } catch (err) {
            showError(err.message);
        } finally {
            btn.disabled = false;
        }
    });

    resetForm?.addEventListener('submit', async e => {
        e.preventDefault();
        if (!targetReset) return;
        const d = Object.fromEntries(new FormData(resetForm));
        const btn = resetForm.querySelector('button[type=submit]');
        const nama = targetReset.nama;
        btn.disabled = true;
        try {
            await api(`/api/owner/karyawan/${targetReset.id}/kata-sandi`, {
                method: 'PUT',
                body: JSON.stringify({ password: d.password, password_confirmation: d.password_confirmation })
            });
            closeReset();
            msg(`Password ${nama} berhasil direset.`, true);
        } catch (err) {
            resetMsg.textContent = err.message;
            resetMsg.hidden = false;
        } finally {
            btn.disabled = false;
        }
    });

    rows.addEventListener('click', async e => {
        const b = e.target.closest('button[data-aksi]');
        if (!b) return;
        const a = akun.find(x => String(x.id) === b.dataset.id);
        if (!a) return;

        try {
            if (b.dataset.aksi === 'status') {
                const aktif = Number(a.aktif) === 1;
                if (aktif && !confirm(`Nonaktifkan akun ${a.nama}? Pengguna tidak akan bisa login sampai diaktifkan lagi.`)) return;
                await api(`/api/owner/karyawan/${a.id}/status`, { method: 'PATCH', body: JSON.stringify({ aktif: !aktif }) });
                await muat();
                msg(aktif ? 'Akun dinonaktifkan.' : 'Akun diaktifkan.', true);
            } else if (b.dataset.aksi === 'reset') {
                targetReset = a;
                $('reset-title').textContent = `Reset Password · ${a.nama}`;
                resetMsg.hidden = true;
                resetForm.reset();
                resetModal.showModal();
            } else if (b.dataset.aksi === 'hapus') {
                if (!confirm(`Hapus akun ${a.nama} secara permanen? Akun yang sudah punya riwayat aktivitas tidak bisa dihapus.`)) return;
                await api(`/api/owner/karyawan/${a.id}`, { method: 'DELETE' });
                await muat();
                msg('Akun dihapus.', true);
            }
        } catch (err) {
            msg(err.message, false);
        }
    });

    muat().catch(err => {
        rows.innerHTML = `<tr><td colspan="7" class="owner-empty">Gagal memuat data: ${esc(err.message)}</td></tr>`;
    });
});
