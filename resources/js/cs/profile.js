import { api } from './api.js';

// Halaman Profil: ubah nama (PUT /api/profil) dan ganti password (PUT /api/profil/kata-sandi).
// Username dan peran tidak bisa diubah sendiri.

function tampilkanPesan(el, teks, galat = false) {
    if (!el) return;
    el.textContent = teks;
    el.classList.toggle('error', galat);
    el.hidden = !teks;
}

document.addEventListener('DOMContentLoaded', function () {
    // ===== EDIT PROFIL =====
    const editBtn = document.getElementById('edit-profile-btn');
    const cancelBtn = document.getElementById('cancel-profile-btn');
    const saveBtn = document.getElementById('save-profile-btn');
    const profileForm = document.getElementById('profile-form');
    const profileActions = document.getElementById('profile-actions');
    const pesanProfil = document.getElementById('profile-message');

    if (editBtn && profileForm && profileActions) {
        const inputNama = profileForm.querySelector('input[name="nama"]');
        let namaAsli = inputNama?.value ?? '';

        const setEditMode = (aktif) => {
            if (inputNama) inputNama.readOnly = !aktif;
            profileActions.classList.toggle('show', aktif);
            editBtn.style.display = aktif ? 'none' : 'flex';
            if (aktif) inputNama?.focus();
        };

        editBtn.addEventListener('click', () => {
            namaAsli = inputNama?.value ?? '';
            tampilkanPesan(pesanProfil, '');
            setEditMode(true);
        });

        cancelBtn?.addEventListener('click', () => {
            if (inputNama) inputNama.value = namaAsli;
            tampilkanPesan(pesanProfil, '');
            setEditMode(false);
        });

        saveBtn?.addEventListener('click', async () => {
            const nama = (inputNama?.value ?? '').trim();
            saveBtn.disabled = true;
            tampilkanPesan(pesanProfil, 'Menyimpan...');
            try {
                const hasil = await api('/profil', { method: 'PUT', body: { nama } });
                const baru = hasil.data?.nama ?? nama;
                if (inputNama) inputNama.value = baru;
                namaAsli = baru;
                // Perbarui nama & inisial di halaman (kartu profil dan header).
                document.querySelectorAll('[data-profil-nama], [data-user-name]').forEach((el) => { el.textContent = baru; });
                document.querySelectorAll('[data-profil-inisial], [data-user-initials]').forEach((el) => {
                    el.textContent = baru.slice(0, 2).toUpperCase();
                });
                setEditMode(false);
                tampilkanPesan(pesanProfil, 'Profil berhasil diperbarui.');
            } catch (err) {
                tampilkanPesan(pesanProfil, err.message || 'Gagal menyimpan profil.', true);
            } finally {
                saveBtn.disabled = false;
            }
        });
    }

    // ===== GANTI PASSWORD =====
    const passwordBtn = document.getElementById('change-password-btn');
    const passwordForm = document.getElementById('password-form');
    const simpanPassword = document.getElementById('save-password-btn');
    const pesanPassword = document.getElementById('password-message');

    if (passwordBtn && passwordForm) {
        const bersihkan = () => {
            passwordForm.querySelectorAll('input').forEach((i) => { i.value = ''; });
            tampilkanPesan(pesanPassword, '');
        };

        passwordBtn.addEventListener('click', () => {
            passwordForm.classList.toggle('hidden');
            const tertutup = passwordForm.classList.contains('hidden');
            passwordBtn.textContent = tertutup ? 'Ganti Password' : 'Tutup';
            if (tertutup) bersihkan();
        });

        simpanPassword?.addEventListener('click', async () => {
            const nilai = (nama) => passwordForm.querySelector(`input[name="${nama}"]`)?.value ?? '';
            simpanPassword.disabled = true;
            tampilkanPesan(pesanPassword, 'Menyimpan...');
            try {
                await api('/profil/kata-sandi', {
                    method: 'PUT',
                    body: {
                        kata_sandi_lama: nilai('kata_sandi_lama'),
                        kata_sandi_baru: nilai('kata_sandi_baru'),
                        kata_sandi_baru_confirmation: nilai('kata_sandi_baru_confirmation'),
                    },
                });
                bersihkan();
                tampilkanPesan(pesanPassword, 'Password berhasil diganti.');
            } catch (err) {
                tampilkanPesan(pesanPassword, err.message || 'Gagal mengganti password.', true);
            } finally {
                simpanPassword.disabled = false;
            }
        });
    }
});
