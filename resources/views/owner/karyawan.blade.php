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

    <p id="employee-msg" style="font-size:12px;margin:0 0 10px" aria-live="polite"></p>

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
                        <th>No. Telepon</th>
                        <th>Dibuat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="employee-rows">
                    <tr><td colspan="7" class="owner-empty">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="owner-table-footer">
            <span id="employee-count">&nbsp;</span>
            <span>Data dari database. Akun baru langsung bisa dipakai login.</span>
        </div>
    </section>

</main>

{{-- BUAT AKUN --}}
<dialog id="employee-modal" class="employee-modal" aria-labelledby="employee-modal-title">

    <div class="employee-modal-header">
        <h2 id="employee-modal-title">Buat Akun Karyawan</h2>
        <button type="button" id="employee-close-modal" aria-label="Tutup pop-up">✕</button>
    </div>

    <form id="employee-form" class="employee-modal-body">

        <div class="owner-field">
            <label for="employee-name">Nama Lengkap</label>
            <input type="text" id="employee-name" name="nama"
                minlength="3" maxlength="100" autocomplete="name" required>
        </div>

        <div class="owner-field">
            <label for="employee-username">Username</label>
            <input type="text" id="employee-username" name="username"
                minlength="3" maxlength="50" autocomplete="off" required>
        </div>

        <div class="owner-field">
            <label for="employee-role">Peran</label>
            <select id="employee-role" name="peran" required>
                <option value="CS">Customer Service (CS)</option>
                <option value="PRODUKSI">Produksi</option>
            </select>
        </div>

        <div class="owner-field">
            <label for="employee-phone">No. Telepon (opsional)</label>
            <input type="text" id="employee-phone" name="no_telepon"
                maxlength="30" autocomplete="off" placeholder="Contoh: 0812 3456 7890">
        </div>

        <div class="owner-field">
            <label for="employee-password">Password Awal</label>
            <div class="employee-password-wrap">
                <input type="password" id="employee-password" name="password"
                    minlength="8" autocomplete="new-password" required>
                <button type="button" class="employee-password-toggle"
                    data-password-target="employee-password"
                    aria-label="Tampilkan password">◉</button>
            </div>
            <small>Minimal 8 karakter.</small>
        </div>

        <div class="owner-field">
            <label for="employee-password-confirmation">Konfirmasi Password</label>
            <div class="employee-password-wrap">
                <input type="password" id="employee-password-confirmation"
                    name="password_confirmation"
                    minlength="8" autocomplete="new-password" required>
                <button type="button" class="employee-password-toggle"
                    data-password-target="employee-password-confirmation"
                    aria-label="Tampilkan password">◉</button>
            </div>
        </div>

        <p id="employee-error" class="employee-form-error" role="alert" hidden></p>

        <div class="employee-modal-footer">
            <button type="button" class="owner-btn-light" id="employee-cancel">Batal</button>
            <button type="submit" class="owner-btn">Simpan Karyawan</button>
        </div>
    </form>
</dialog>

{{-- RESET PASSWORD --}}
<dialog id="reset-modal" class="employee-modal" aria-labelledby="reset-title">

    <div class="employee-modal-header">
        <h2 id="reset-title">Reset Password</h2>
        <button type="button" id="reset-close" aria-label="Tutup pop-up">✕</button>
    </div>

    <form id="reset-form" class="employee-modal-body">

        <div class="owner-field">
            <label for="reset-password">Password Baru</label>
            <div class="employee-password-wrap">
                <input type="password" id="reset-password" name="password"
                    minlength="8" autocomplete="new-password" required>
                <button type="button" class="employee-password-toggle"
                    data-password-target="reset-password"
                    aria-label="Tampilkan password">◉</button>
            </div>
            <small>Minimal 8 karakter. Karyawan akan keluar dari semua sesi login.</small>
        </div>

        <div class="owner-field">
            <label for="reset-password-confirmation">Konfirmasi Password</label>
            <div class="employee-password-wrap">
                <input type="password" id="reset-password-confirmation"
                    name="password_confirmation"
                    minlength="8" autocomplete="new-password" required>
                <button type="button" class="employee-password-toggle"
                    data-password-target="reset-password-confirmation"
                    aria-label="Tampilkan password">◉</button>
            </div>
        </div>

        <p id="reset-msg" class="employee-form-error" role="alert" hidden></p>

        <div class="employee-modal-footer">
            <button type="button" class="owner-btn-light" id="reset-cancel">Batal</button>
            <button type="submit" class="owner-btn">Simpan Password</button>
        </div>
    </form>
</dialog>

@vite('resources/js/owner/karyawan.js')

@endsection
