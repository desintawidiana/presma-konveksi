
@extends('layout.owner')

@section('title', 'Manajemen Karyawan | Owner')

@section('content')

@vite('resources/css/owner/karyawan.css')

<main class="owner-main">

    <div class="owner-page-heading">
        <div>
            <h1>Manajemen Karyawan</h1>
            <p>Kelola akun Owner, Customer Service, dan Produksi.</p>
        </div>

        <div class="employee-heading-actions">
            <button type="button" class="owner-btn" id="employee-open-modal">
                + Tambah Karyawan
            </button>
        </div>
    </div>

    <section class="owner-grid owner-metrics">

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Total Akun</div>
            <strong id="employee-total">-</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Customer Service</div>
            <strong id="employee-cs">-</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Produksi</div>
            <strong id="employee-produksi">-</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Nonaktif</div>
            <strong id="employee-nonaktif">-</strong>
        </article>

    </section>

    <section class="owner-card owner-panel">

        <div class="owner-panel-heading">
            <div>
                <h2>Daftar Semua Akun</h2>
                <p>Termasuk Owner, CS, dan Produksi.</p>
            </div>
        </div>

        <div class="employee-table-wrap">

            <table class="owner-table">

                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Jabatan</th>
                        <th>Dibuat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="employee-rows">
                    <tr>
                        <td colspan="7">Memuat data...</td>
                    </tr>
                </tbody>

            </table>

        </div>

        <div class="owner-table-footer">
            <span id="employee-count">Memuat data...</span>
            <span>Data karyawan dari database</span>
        </div>

    </section>

    {{-- Modal Tambah Karyawan --}}
    <dialog id="employee-modal" class="employee-modal"
        aria-labelledby="employee-modal-title">

        <div class="employee-modal-header">
            <h2 id="employee-modal-title">Buat Akun Karyawan</h2>

            <button
                type="button"
                id="employee-close-modal"
                aria-label="Tutup pop-up">
                ✕
            </button>
        </div>

        <form id="employee-form" class="employee-modal-body">

            <div class="owner-field">
                <label for="employee-name">Nama Lengkap</label>
                <input
                    type="text"
                    id="employee-name"
                    name="nama"
                    maxlength="100"
                    autocomplete="name"
                    required>
            </div>

            <div class="owner-field">
                <label for="employee-username">Username</label>
                <input
                    type="text"
                    id="employee-username"
                    name="username"
                    maxlength="50"
                    autocomplete="off"
                    required>
            </div>

            <div class="owner-field">
                <label for="employee-phone">No. Telepon (opsional)</label>
                <input
                    type="text"
                    id="employee-phone"
                    name="no_telepon"
                    maxlength="30"
                    placeholder="08xxxxxxxxxx">
            </div>

            <div class="owner-field">
                <label for="employee-role">Peran</label>
                <select id="employee-role" name="peran" required>
                    <option value="CS">Customer Service (CS)</option>
                    <option value="PRODUKSI">Produksi</option>
                </select>
            </div>

            <div class="owner-field">
                <label for="employee-jabatan">Jabatan</label>
                <input
                    type="text"
                    id="employee-jabatan"
                    name="jabatan"
                    maxlength="100"
                    placeholder="Contoh: Staff Customer Service">
            </div>

            <div class="owner-field">
                <label for="employee-password">Password Awal</label>

                <div class="employee-password-wrap">
                    <input
                        type="password"
                        id="employee-password"
                        name="password"
                        minlength="8"
                        autocomplete="new-password"
                        required>

                    <button
                        type="button"
                        class="employee-password-toggle"
                        data-password-target="employee-password"
                        aria-label="Tampilkan password">
                        ◉
                    </button>
                </div>

                <small>Minimal 8 karakter.</small>
            </div>

            <div class="owner-field">
                <label for="employee-password-confirmation">
                    Konfirmasi Password
                </label>

                <div class="employee-password-wrap">
                    <input
                        type="password"
                        id="employee-password-confirmation"
                        name="password_confirmation"
                        minlength="8"
                        autocomplete="new-password"
                        required>

                    <button
                        type="button"
                        class="employee-password-toggle"
                        data-password-target="employee-password-confirmation"
                        aria-label="Tampilkan password">
                        ◉
                    </button>
                </div>
            </div>

            <p
                id="employee-error"
                class="employee-form-error"
                role="alert"
                hidden>
            </p>

            <div class="employee-modal-footer">

                <button
                    type="button"
                    class="owner-btn-light"
                    id="employee-cancel">
                    Batal
                </button>

                <button type="submit" class="owner-btn">
                    Simpan Karyawan
                </button>

            </div>

        </form>

    </dialog>

    {{-- Modal Reset Password --}}
    <div class="owner-modal" id="reset-modal">

        <div class="owner-modal-backdrop" data-close-modal></div>

        <section class="owner-modal-content">

            <button
                class="owner-modal-close"
                type="button"
                data-close-modal>
                <span class="material-symbols-outlined">close</span>
            </button>

            <h2
                style="font-size:16px;font-weight:700"
                id="reset-title">
                Reset Password
            </h2>

            <form class="owner-form-grid" id="reset-form">

                <div class="owner-field full">
                    <label>Password Baru</label>
                    <input
                        type="password"
                        name="password"
                        minlength="8"
                        required
                        autocomplete="new-password">
                </div>

                <div class="owner-field full">
                    <label>Konfirmasi Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        minlength="8"
                        required
                        autocomplete="new-password">
                </div>

                <p
                    class="full"
                    id="reset-msg"
                    style="font-size:12px;margin:0">
                </p>

                <div class="owner-modal-actions full">

                    <button
                        type="button"
                        class="owner-btn-light"
                        data-close-modal>
                        Batal
                    </button>

                    <button class="owner-btn" type="submit">
                        Simpan Password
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

    const tgl = d => {
        const x = new Date(String(d).slice(0, 10) + 'T00:00:00');

        return isNaN(x)
            ? esc(d)
            : x.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
    };

    const pesan = (t, ok) => {
        const el = $('employee-error');
        el.textContent = t;
        el.hidden = false;
        el.style.color = ok ? '#27633b' : '#b42318';
    };

    const svg = p => `
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true">
            ${p}
        </svg>
    `;

    const IKON = {
        status: svg(
            '<rect x="2" y="6" width="20" height="12" rx="6"/><circle cx="16" cy="12" r="3"/>'
        ),

        reset: svg(
            '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3 21 2"/><path d="M17 6l3 3"/>'
        ),

        hapus: svg(
            '<path d="M3 6h18M9 6V4h6v2"/><path d="M5 6l1 14h12l1-14"/><path d="M10 10v6m4-6v6"/>'
        )
    };

    let akun = [];
    const modal = $('employee-modal');

    // Membuka dan menutup modal tambah karyawan
    $('employee-open-modal').addEventListener('click', () => {
        $('employee-form').reset();
        $('employee-error').hidden = true;
        modal.showModal();
    });

    $('employee-close-modal').addEventListener('click', () => {
        modal.close();
    });

    $('employee-cancel').addEventListener('click', () => {
        modal.close();
    });

    // Menampilkan data karyawan
    const render = j => {

        akun = j.data || [];

        $('employee-total').textContent = j.ringkasan.total;
        $('employee-cs').textContent = j.ringkasan.cs;
        $('employee-produksi').textContent = j.ringkasan.produksi;
        $('employee-nonaktif').textContent = j.ringkasan.nonaktif;

        $('employee-count').textContent =
            `Menampilkan ${akun.length} akun`;

        $('employee-rows').innerHTML = akun.map(a => {

            const owner = String(a.peran).split(',').includes('OWNER');
            const aktif = Number(a.aktif) === 1;

            const jabatan = a.jabatan || (
                owner
                    ? 'Pemilik'
                    : String(a.peran).includes('CS')
                        ? 'Staff Customer Service'
                        : 'Staff Produksi'
            );

            const aksi = owner
                ? '<span class="owner-muted">Akun utama</span>'
                : `
                    <button
                        type="button"
                        class="employee-action-icon"
                        data-aksi="status"
                        data-id="${a.id}"
                        title="${aktif ? 'Nonaktifkan' : 'Aktifkan'} akun"
                        aria-label="${aktif ? 'Nonaktifkan' : 'Aktifkan'} akun">
                        ${IKON.status}
                    </button>

                    <button
                        type="button"
                        class="employee-action-icon"
                        data-aksi="reset"
                        data-id="${a.id}"
                        title="Reset password"
                        aria-label="Reset password">
                        ${IKON.reset}
                    </button>

                    <button
                        type="button"
                        class="employee-action-icon employee-delete"
                        data-aksi="hapus"
                        data-id="${a.id}"
                        title="Hapus akun"
                        aria-label="Hapus akun">
                        ${IKON.hapus}
                    </button>
                `;

            return `
                <tr>
                    <td>${esc(a.nama)}</td>
                    <td>${esc(a.username)}</td>
                    <td>${esc(a.peran)}</td>
                    <td>${esc(jabatan)}</td>
                    <td>${tgl(a.dibuat_pada)}</td>

                    <td>
                        <span class="employee-status ${aktif ? 'is-active' : 'is-inactive'}">
                            ${aktif ? 'Aktif' : 'Nonaktif'}
                        </span>
                    </td>

                    <td>
                        <div class="employee-actions">
                            ${aksi}
                        </div>
                    </td>
                </tr>
            `;

        }).join('') || `
            <tr>
                <td colspan="7">Belum ada data karyawan.</td>
            </tr>
        `;

    };

    const muat = async () => {
        render(await api('/api/owner/karyawan'));
    };

    // Membuat akun karyawan
    $('employee-form').addEventListener('submit', async e => {

        e.preventDefault();

        const form = e.currentTarget;
        const btn = form.querySelector('button[type=submit]');
        const d = Object.fromEntries(new FormData(form));

        $('employee-error').hidden = true;
        btn.disabled = true;

        try {

            await api('/api/owner/karyawan', {
                method: 'POST',

                body: JSON.stringify({
                    nama: d.nama.trim(),
                    username: d.username.trim(),
                    no_telepon: d.no_telepon || null,
                    peran: d.peran,
                    password: d.password,
                    password_confirmation: d.password_confirmation
                })
            });

            form.reset();
            modal.close();

            await muat();

            alert('Akun berhasil dibuat dan tersimpan di database.');

        } catch (err) {

            pesan(err.message, false);

        } finally {

            btn.disabled = false;

        }

    });

    // Aksi pada tabel karyawan
    let targetReset = null;

    $('employee-rows').addEventListener('click', async e => {

        const b = e.target.closest('button[data-aksi]');

        if (!b) return;

        const a = akun.find(x => String(x.id) === b.dataset.id);

        if (!a) return;

        const aksi = b.dataset.aksi;

        try {

            if (aksi === 'status') {

                const aktif = Number(a.aktif) === 1;

                if (
                    aktif &&
                    !confirm(`Nonaktifkan akun ${a.nama}?`)
                ) {
                    return;
                }

                await api(`/api/owner/karyawan/${a.id}/status`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        aktif: !aktif
                    })
                });

                await muat();

            } else if (aksi === 'reset') {

                targetReset = a;

                $('reset-title').textContent =
                    `Reset Password · ${a.nama}`;

                $('reset-msg').textContent = '';
                $('reset-form').reset();

                $('reset-modal').classList.add('open');

            } else if (aksi === 'hapus') {

                if (
                    !confirm(
                        `Hapus akun ${a.nama} secara permanen?`
                    )
                ) {
                    return;
                }

                await api(`/api/owner/karyawan/${a.id}`, {
                    method: 'DELETE'
                });

                await muat();

            }

        } catch (err) {

            alert(err.message);

        }

    });

    // Reset password
    $('reset-form').addEventListener('submit', async e => {

        e.preventDefault();

        const form = e.currentTarget;
        const d = Object.fromEntries(new FormData(form));
        const btn = form.querySelector('button[type=submit]');

        if (!targetReset) return;

        btn.disabled = true;

        try {

            await api(
                `/api/owner/karyawan/${targetReset.id}/kata-sandi`,
                {
                    method: 'PUT',
                    body: JSON.stringify({
                        password: d.password,
                        password_confirmation: d.password_confirmation
                    })
                }
            );

            $('reset-modal').classList.remove('open');
            form.reset();

            alert('Password berhasil diubah.');

            targetReset = null;

        } catch (err) {

            $('reset-msg').textContent = err.message;
            $('reset-msg').style.color = '#b42318';

        } finally {

            btn.disabled = false;

        }

    });

    // Tutup modal reset password
    document.querySelectorAll('[data-close-modal]').forEach(el => {

        el.addEventListener('click', () => {
            $('reset-modal').classList.remove('open');
        });

    });

    // Tampilkan/sembunyikan password
    document.querySelectorAll('[data-password-target]').forEach(btn => {

        btn.addEventListener('click', () => {

            const input = $(btn.dataset.passwordTarget);

            if (!input) return;

            input.type = input.type === 'password'
                ? 'text'
                : 'password';

        });

    });

    // Memuat data pertama kali
    muat().catch(err => {

        $('employee-rows').innerHTML = `
            <tr>
                <td colspan="7">
                    Gagal memuat data: ${esc(err.message)}
                </td>
            </tr>
        `;

    });

});
</script>

@endsection
