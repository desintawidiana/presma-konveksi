
@vite(['resources/css/notifikasi.css', 'resources/js/notifikasi.js'])

<header
    class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-[120] flex items-center justify-between px-space-lg cs-header">

    <button aria-expanded="false"
        aria-label="Buka navigasi Customer Service"
        class="cs-menu-toggle"
        id="cs-menu-toggle"
        type="button">
        <span class="material-symbols-outlined">menu</span>
    </button>

    <!-- Breadcrumb -->
    @php
        $csCurrentPage = match (true) {
            request()->routeIs('dashboard.cs', 'cs.preview') => 'Dashboard',
            request()->routeIs('cs.customer', 'cs.customer.preview') => 'Customer',
            request()->routeIs('cs.order.baru') => 'Buat Order Baru',
            request()->routeIs('cs.order', 'cs.order.detail', 'cs.order.preview') => 'Order',
            request()->routeIs('cs.work-order', 'cs.work-order.preview') => 'Work Order',
            request()->routeIs('cs.invoice', 'cs.invoice-pembayaran.preview') => 'Invoice & Pembayaran',
            request()->routeIs('tracking.index', 'cs.tracking', 'cs.tracking.preview') => 'Tracking Order',
            request()->routeIs('cs.invoice.create', 'cs.invoice-create.preview') => 'Buat Invoice',
            request()->routeIs('cs.pembayaran.create', 'cs.pembayaran-create.preview') => 'Input Pembayaran',
            request()->routeIs('cs.notification') => 'Notifikasi',
            request()->routeIs('cs.profile') => 'Profil Saya',
            default => trim($__env->yieldContent('title')) ?: 'Customer Service',
        };
    @endphp

    <nav aria-label="Breadcrumb"
        class="flex min-w-0 items-center gap-2 text-[12px] sm:text-[13px]">

        <span class="whitespace-nowrap text-secondary">
            Customer Service
        </span>

        <span class="material-symbols-outlined text-[15px] text-[#A39A9A]"
            aria-hidden="true">
            chevron_right
        </span>

        <span class="truncate font-semibold text-on-surface" aria-current="page">
            {{ $csCurrentPage }}
        </span>
    </nav>

    <!-- Header Actions -->
    <div class="flex items-center gap-4 shrink-0">

        <!-- NOTIFIKASI -->
        <div class="relative" data-nf-bell="CS">

            <button
                type="button"
                aria-label="Buka notifikasi"
                aria-controls="cs-notification-menu"
                aria-expanded="false"
                onclick="event.stopPropagation(); const menu=document.getElementById('cs-notification-menu'); document.querySelectorAll('.cs-header-dropdown').forEach(el=>{if(el!==menu)el.classList.add('hidden')}); menu?.classList.toggle('hidden'); this.setAttribute('aria-expanded', String(!menu?.classList.contains('hidden')));"
                class="relative z-[1] flex items-center justify-center w-9 h-9 rounded-lg hover:bg-surface-container-high text-secondary hover:text-on-surface transition-colors">

                <span class="material-symbols-outlined text-[20px]">
                    notifications
                </span>

                <span class="nf-badge" data-nf-badge></span>
            </button>

            <!-- Dropdown Notifikasi -->
            <div id="cs-notification-menu"
                class="cs-header-dropdown hidden absolute right-0 top-12 w-80 bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden">

                <div class="nf-dd-head">
                    <strong>Notifikasi</strong>
                    <span class="nf-dd-count" data-nf-count></span>
                </div>

                <div class="nf-dd-list" data-nf-list>
                    <p class="nf-dd-empty">Memuat...</p>
                </div>

                <a href="{{ route('cs.notification') }}" class="nf-dd-foot">
                    Lihat semua notifikasi
                </a>
            </div>
        </div>

        <!-- PROFIL CS -->
        @php
            $csUserName = auth()->user()->nama ?? 'Customer Service';
            $csUserLogin = auth()->user()->username ?? '-';
        @endphp

        <div class="cs-dropdown-wrap">

            <button
                type="button"
                class="cs-profile-toggle"
                id="cs-profile-toggle"
                aria-expanded="false"
                aria-controls="cs-profile-menu"
                onclick="event.stopPropagation(); const menu=document.getElementById('cs-profile-menu'); const isOpen=!menu.classList.contains('hidden'); document.querySelectorAll('.cs-header-dropdown, .cs-profile-dropdown').forEach(el=>el.classList.add('hidden')); menu.classList.toggle('hidden', isOpen); this.setAttribute('aria-expanded', String(!isOpen));">

                <span class="cs-avatar">
                    {{ strtoupper(substr($csUserName, 0, 2)) }}
                </span>

                <span class="cs-profile-copy">
                    <b>{{ $csUserName }}</b>
                    <small>Customer Service</small>
                </span>

                <span class="material-symbols-outlined">
                    arrow_drop_down
                </span>
            </button>

            <!-- Dropdown Profil -->
            <div class="cs-dropdown cs-profile-dropdown hidden"
                id="cs-profile-menu">

                <div class="cs-dropdown-user">
                    <b>{{ $csUserName }}</b>
                    <small>{{ $csUserLogin }}</small>
                </div>

                <a href="{{ route('cs.profile') }}">
                    <span class="material-symbols-outlined">
                        account_circle
                    </span>
                    Profil Saya
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit">
                        <span class="material-symbols-outlined">
                            logout
                        </span>
                        Keluar Akun
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

<script>
    // Menutup dropdown ketika pengguna klik di luar header
    document.addEventListener('click', function () {
        document.querySelectorAll(
            '.cs-header-dropdown, .cs-profile-dropdown'
        ).forEach(function (menu) {
            menu.classList.add('hidden');
        });

        document.querySelectorAll(
            '#cs-profile-toggle, [aria-controls="cs-notification-menu"]'
        ).forEach(function (button) {
            button.setAttribute('aria-expanded', 'false');
        });
    });
</script>
