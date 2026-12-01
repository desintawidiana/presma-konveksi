
@extends('layout.owner')

@section('title', 'Manajemen Karyawan | Owner')

@section('content')

@php
    $employees = collect([
        (object) [
            'id' => 1,
            'nama' => 'Owner Presma',
            'username' => 'owner@presmakonveksi.com',
            'peran' => 'OWNER',
            'jabatan' => 'Pemilik',
            'aktif' => 1,
            'dibuat_pada' => '2026-10-21',
        ],
        (object) [
            'id' => 2,
            'nama' => 'Customer Service Presma',
            'username' => 'cs.order@presmakonveksi.com',
            'peran' => 'CS',
            'jabatan' => 'Staff Customer Service',
            'aktif' => 1,
            'dibuat_pada' => '2026-10-21',
        ],
        (object) [
            'id' => 3,
            'nama' => 'Produksi Presma',
            'username' => 'produksi.spv@presmakonveksi.com',
            'peran' => 'PRODUKSI',
            'jabatan' => 'Supervisor Produksi',
            'aktif' => 1,
            'dibuat_pada' => '2026-10-21',
        ],
    ]);
@endphp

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
            <strong id="employee-total">{{ $employees->count() }}</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Customer Service</div>
            <strong id="employee-cs">{{ $employees->where('peran', 'CS')->count() }}</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Produksi</div>
            <strong id="employee-produksi">{{ $employees->where('peran', 'PRODUKSI')->count() }}</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Nonaktif</div>
            <strong id="employee-nonaktif">{{ $employees->where('aktif', 0)->count() }}</strong>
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
                    @foreach ($employees as $employee)
                        <tr>
                            <td>{{ $employee->nama }}</td>
                            <td>{{ $employee->username }}</td>
                            <td>{{ $employee->peran }}</td>
                            <td>{{ $employee->jabatan }}</td>
                            <td>{{ \Carbon\Carbon::parse($employee->dibuat_pada)->format('d/m/Y') }}</td>
                            <td>
                                <span class="employee-status is-active">Aktif</span>
                            </td>
                            <td>
                                <div class="employee-actions">
                                    @if ($employee->peran === 'OWNER')
                                        <span class="owner-muted">Akun utama</span>
                                    @else
                                        <button type="button"
                                            class="employee-action-icon"
                                            title="Nonaktifkan akun"
                                            aria-label="Nonaktifkan akun">
                                            <svg viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="2" y="6" width="20" height="12" rx="6"/>
                                                <circle cx="16" cy="12" r="3"/>
                                            </svg>
                                        </button>
                                        <button type="button"
                                            class="employee-action-icon employee-delete"
                                            title="Hapus akun"
                                            aria-label="Hapus akun">
                                            <svg viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18M9 6V4h6v2"/>
                                                <path d="M5 6l1 14h12l1-14"/>
                                                <path d="M10 10v6m4-6v6"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="owner-table-footer">
            <span id="employee-count">
                Menampilkan {{ $employees->count() }} akun contoh
            </span>
            <span>Data demo — belum terhubung database</span>
        </div>
    </section>

</main>

<dialog id="employee-modal" class="employee-modal"
    aria-labelledby="employee-modal-title">

    <div class="employee-modal-header">
        <h2 id="employee-modal-title">Buat Akun Karyawan</h2>
        <button type="button" id="employee-close-modal" aria-label="Tutup pop-up">
            ✕
        </button>
    </div>

    <form id="employee-form" class="employee-modal-body">

        <div class="owner-field">
            <label for="employee-name">Nama Lengkap</label>
            <input type="text" id="employee-name" name="nama"
                maxlength="100" autocomplete="name" required>
        </div>

        <div class="owner-field">
            <label for="employee-username">Username</label>
            <input type="text" id="employee-username" name="username"
                maxlength="50" autocomplete="off" required>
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
            <input type="text" id="employee-jabatan" name="jabatan"
                maxlength="100"
                placeholder="Contoh: Staff Customer Service"
                required>
        </div>

        <div class="owner-field">
            <label for="employee-password">Password Awal</label>
            <div class="employee-password-wrap">
                <input type="password" id="employee-password" name="password"
                    minlength="8" autocomplete="new-password" required>

                <button type="button"
                    class="employee-password-toggle"
                    data-password-target="employee-password"
                    aria-label="Tampilkan password">
                    ◉
                </button>
            </div>
            <small>Minimal 8 karakter.</small>
        </div>

        <div class="owner-field">
            <label for="employee-password-confirmation">Konfirmasi Password</label>
            <div class="employee-password-wrap">
                <input type="password"
                    id="employee-password-confirmation"
                    name="password_confirmation"
                    minlength="8" autocomplete="new-password" required>

                <button type="button"
                    class="employee-password-toggle"
                    data-password-target="employee-password-confirmation"
                    aria-label="Tampilkan password">
                    ◉
                </button>
            </div>
        </div>

        <p id="employee-error" class="employee-form-error"
            role="alert" hidden></p>

        <p class="employee-demo-note">
            Mode demo: password tidak disimpan dan akun belum dapat digunakan untuk login.
            Jabatan hanya disimpan sebagai data demo di browser.
        </p>

        <div class="employee-modal-footer">
            <button type="button" class="owner-btn-light" id="employee-cancel">
                Batal
            </button>
            <button type="submit" class="owner-btn">
                Simpan Karyawan
            </button>
        </div>
    </form>
</dialog>

<script>
    window.initialEmployees = @json($employees->values());
</script>

@vite('resources/js/owner/karyawan.js')

@endsection
