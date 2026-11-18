@extends('layout.cs')

@section('title', 'My Profile | Presma Konveksi')

@php
    $pengguna = auth()->user();
    $labelPeran = collect(explode(',', (string) $pengguna->peran))
        ->map(fn ($r) => ['CS' => 'Customer Service', 'OWNER' => 'Owner', 'PRODUKSI' => 'Produksi'][trim($r)] ?? trim($r))
        ->implode(' & ');
@endphp
@section('content')
<br><br>
        <!-- Informasi Profil -->
        <div class="profile-main-card">

            <div class="profile-cover"></div>

            <div class="profile-identity">
                <div class="profile-large-avatar">
                    <span data-profil-inisial>{{ strtoupper(mb_substr($pengguna->nama ?? 'CS', 0, 2)) }}</span>
                </div>

                <div class="profile-identity-info">
                    <h2 data-profil-nama>{{ $pengguna->nama }}</h2>
                    <p>{{ $labelPeran }}</p>
                    <span class="profile-status">
                        <span></span> Akun Aktif
                    </span>
                </div>
            </div>

            <div class="profile-divider"></div>

            <!-- Data Pribadi -->
            <div class="profile-section">
                <div class="profile-section-heading">
                    <div>
                        <h3>Informasi Pribadi</h3>
                        <p>Informasi dasar akun Customer Service.</p>
                    </div>
                    <button type="button" id="edit-profile-btn">
                        <span class="material-symbols-outlined">edit</span>
                        Edit Profil
                    </button>
                </div>

                <form id="profile-form">

                    <div class="profile-form-grid">

                        <div class="profile-field">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" value="{{ $pengguna->nama }}" maxlength="100" readonly>
                        </div>

                        <div class="profile-field">
                            <label>Username</label>
                            <input type="text" value="{{ $pengguna->username }}" readonly>
                        </div>

                        <div class="profile-field">
                            <label>Peran</label>
                            <input type="text" value="{{ $labelPeran }}" readonly>
                        </div>

                        <div class="profile-field">
                            <label>Bergabung Sejak</label>
                            <input type="text" value="{{ optional($pengguna->dibuat_pada)->translatedFormat('d F Y') }}" readonly>
                        </div>

                    </div>

                    <p class="profile-message" id="profile-message" role="status" hidden></p>

                    <div class="profile-form-actions" id="profile-actions">
                        <button type="button" id="cancel-profile-btn" class="btn-cancel-profile">Batal</button>

                        <button type="button" id="save-profile-btn" class="btn-save-profile">Simpan Perubahan</button>
                    </div>

                </form>
            </div>

        </div>

        <!-- Keamanan Akun -->
        <div class="profile-security-card">

            <div class="profile-section-heading">
                <div>
                    <h3>Keamanan Akun</h3>
                    <p>Kelola keamanan dan akses akun Anda.</p>
                </div>
            </div>

            <div class="security-item">
                <div class="security-item-icon">
                    <span class="material-symbols-outlined">lock</span>
                </div>

                <div class="security-item-info">
                    <strong>Password</strong>
                    <p>Perbarui password untuk menjaga keamanan akun.</p>
                </div>

                <button type="button" id="change-password-btn">
                    Ganti Password
                </button>
            </div>

            <div id="password-form" class="password-form hidden">
                <div class="profile-field">
                    <label>Password Saat Ini</label>
                    <input type="password" name="kata_sandi_lama" autocomplete="current-password" placeholder="Masukkan password saat ini">
                </div>

                <div class="profile-field">
                    <label>Password Baru</label>
                    <input type="password" name="kata_sandi_baru" autocomplete="new-password" placeholder="Minimal 8 karakter">
                </div>

                <div class="profile-field">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="kata_sandi_baru_confirmation" autocomplete="new-password" placeholder="Ulangi password baru">
                </div>

                <p class="profile-message" id="password-message" role="status" hidden></p>

                <div class="profile-form-actions show">
                    <button type="button" id="save-password-btn" class="btn-save-profile">Simpan Password</button>
                </div>
            </div>

        </div>

    </div>
@endsection
