@vite(['resources/css/notifikasi.css', 'resources/js/notifikasi.js'])
<header class="produksi-header fixed top-0 left-64 right-0 z-40 flex h-16 items-center justify-between bg-white/95 px-6 shadow-sm">
 @php
  $prodCurrentPage = match (true) {
   request()->routeIs('dashboard.produksi') => 'Dashboard',
   request()->routeIs('produksi.order') => 'List Order',
   request()->routeIs('produksi.proses') => 'Proses Produksi',
   request()->routeIs('produksi.stok') => 'Stok Bahan',
   request()->routeIs('produksi.pembelian') => 'Pembelian Bahan',
   request()->routeIs('cs.tracking*') => 'Tracking',
   request()->routeIs('produksi.notifikasi') => 'Notifikasi',
   request()->routeIs('produksi.profil') => 'Profil Saya',
   default => trim($__env->yieldContent('title')) ?: 'Produksi',
  };
  $prodUserName = auth()->user()->nama ?? auth()->user()->name ?? 'Kepala Produksi';
 @endphp
 <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-[12px] sm:text-[13px]"><span class="whitespace-nowrap text-secondary">Produksi</span><span class="material-symbols-outlined text-[15px] text-[#A39A9A]">chevron_right</span><strong class="truncate font-semibold text-on-surface" aria-current="page">{{ $prodCurrentPage }}</strong></nav>
 <div class="flex shrink-0 items-center gap-4">
  <div class="relative" data-nf-bell="PRODUKSI">
   <button type="button" onclick="toggleProduksiMenu('prod-notification-menu')" aria-label="Notifikasi" class="relative flex h-9 w-9 items-center justify-center rounded-lg text-secondary transition-colors hover:bg-surface-container-high"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="nf-badge" data-nf-badge></span></button>
   <div id="prod-notification-menu" class="prod-header-dropdown hidden absolute right-0 top-12 w-80 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-xl">
    <div class="nf-dd-head"><strong>Notifikasi</strong><span class="nf-dd-count" data-nf-count></span></div>
    <div class="nf-dd-list" data-nf-list><p class="nf-dd-empty">Memuat...</p></div>
    <a href="{{ route('produksi.notifikasi') }}" class="nf-dd-foot">Lihat semua notifikasi</a>
   </div>
  </div>
  <span class="h-7 w-px bg-gray-200"></span>
  <div class="relative">
   <button type="button" onclick="toggleProduksiMenu('prod-profile-menu')" class="flex cursor-pointer select-none items-center gap-2.5 rounded-full px-2 py-1.5 transition-colors hover:bg-gray-100">
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#830909] text-xs font-bold tracking-wider text-white">{{ strtoupper(substr($prodUserName,0,2)) }}</span>
    <span class="flex flex-col text-left leading-tight"><b class="text-xs font-semibold text-gray-800">{{ $prodUserName }}</b><small class="text-[10px] text-gray-500">Kepala Produksi</small></span>
    <span class="material-symbols-outlined text-[18px] text-secondary">arrow_drop_down</span>
   </button>
   <div id="prod-profile-menu" class="prod-header-dropdown hidden absolute right-0 top-12 w-56 rounded-xl border border-gray-100 bg-white p-2 shadow-xl">
    <div class="border-b px-3 py-2"><b class="block text-xs text-gray-800">{{ $prodUserName }}</b><small class="mt-1 block text-[10px] text-gray-500">Kepala Produksi Presma</small><small class="mt-1 block text-[10px] text-gray-400">{{ auth()->user()->username ?? '' }}</small></div>
    <a href="{{ route('produksi.profil') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-xs text-gray-700 hover:bg-gray-50"><span class="material-symbols-outlined text-lg">person</span>Profil Saya</a>
    <div class="my-1 border-t"></div><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-xs text-red-600 hover:bg-red-50"><span class="material-symbols-outlined text-lg">logout</span>Keluar Akun</button></form>
   </div>
  </div>
 </div>
</header>
<script>
function toggleProduksiMenu(id){const target=document.getElementById(id);document.querySelectorAll('.prod-header-dropdown').forEach(el=>{if(el!==target)el.classList.add('hidden')});target?.classList.toggle('hidden')}
document.addEventListener('click',e=>{if(!e.target.closest('.produksi-header'))document.querySelectorAll('.prod-header-dropdown').forEach(el=>el.classList.add('hidden'))});
</script>