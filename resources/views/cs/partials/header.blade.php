@vite(['resources/css/notifikasi.css', 'resources/js/notifikasi.js'])
<header
    class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg cs-header">

    <button aria-expanded="false" aria-label="Buka navigasi Customer Service" class="cs-menu-toggle" id="cs-menu-toggle"
        type="button">
        <span class="material-symbols-outlined">menu</span>
    </button>

    <!-- Breadcrumb: nama modul dan halaman aktif -->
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
    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-[12px] sm:text-[13px]">
        <a href="{{ route('dashboard.cs') }}" class="whitespace-nowrap text-secondary transition-colors hover:text-[#830909]">Presma Operations</a>
        <span class="material-symbols-outlined text-[15px] text-[#A39A9A]" aria-hidden="true">chevron_right</span>
        <span class="whitespace-nowrap text-secondary">Customer Service</span>
        <span class="material-symbols-outlined text-[15px] text-[#A39A9A]" aria-hidden="true">chevron_right</span>
        <span class="truncate font-semibold text-on-surface" aria-current="page">{{ $csCurrentPage }}</span>
    </nav>

    <!-- Header Actions -->
    <div class="flex items-center gap-4 shrink-0">

        <!-- NOTIFIKASI (data dari /api/notifikasi, diisi resources/js/notifikasi.js) -->
        <div class="relative" data-nf-bell="CS">
            <button type="button" onclick="toggleCsMenu('cs-notification-menu')" aria-label="Notifikasi"
                class="relative flex items-center justify-center w-9 h-9 rounded-lg hover:bg-surface-container-high text-secondary hover:text-on-surface transition-colors">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span class="nf-badge" data-nf-badge></span>
            </button>

            <div id="cs-notification-menu"
                class="cs-header-dropdown hidden absolute right-0 top-12 w-80 bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden">
                <div class="nf-dd-head">
                    <strong>Notifikasi</strong>
                    <span class="nf-dd-count" data-nf-count></span>
                </div>
                <div class="nf-dd-list" data-nf-list><p class="nf-dd-empty">Memuat...</p></div>
                <a href="{{ route('cs.notification') }}" class="nf-dd-foot">Lihat semua notifikasi</a>
            </div>
        </div>

        <!-- PROFIL CS -->
        <div class="relative">

            <button type="button" onclick="toggleCsMenu('cs-profile-menu')"
                class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1 rounded-full hover:bg-surface-container-high transition-colors cursor-pointer select-none">

                <div
                    class="w-8 h-8 rounded-full bg-primary-container text-on-primary font-bold text-label-sm flex items-center justify-center shrink-0 tracking-wider shadow-sm" data-user-initials>
                    {{ strtoupper(mb_substr(auth()->user()->nama ?? 'CS', 0, 2)) }}
                </div>

                <div class="flex flex-col text-left leading-tight">
                    <span class="font-title-sm text-title-sm text-on-surface font-semibold" data-user-name>
                        {{ auth()->user()->nama ?? 'Pengguna' }}
                    </span>
                    <span class="font-label-sm text-label-sm text-secondary">
                        Customer Service
                    </span>
                </div>

                <span class="material-symbols-outlined text-secondary text-[18px] ml-0.5">
                    arrow_drop_down
                </span>
            </button>

            <!-- Dropdown Profil -->
            <div id="cs-profile-menu"
                class="cs-header-dropdown hidden absolute right-0 top-12 w-56 bg-white rounded-xl shadow-xl border border-gray-100 p-2">

                <a href="{{ route('cs.profile') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                    <span class="material-symbols-outlined text-lg">person</span>
                    Profil Saya
                </a>

                <div class="border-t my-2"></div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-red-500 hover:bg-red-50">
                        <span class="material-symbols-outlined text-lg">logout</span>
                        Keluar
                    </button>
                </form>

            </div>
        </div>

    </div>
</header>
