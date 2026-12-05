<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Produksi | Presma Operations')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="{{ asset('js/produksi/tailwind-config.js') }}"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    
    @vite([
        'resources/css/app.css',
        'resources/css/produksi/produksi.css',
        'resources/css/tracking.css',
        'resources/js/app.js',
        'resources/js/produksi/produksi.js'
    ])
</head>
<body class="bg-[#f6f8f8] text-[#191c1c] antialiased">
    <button type="button" class="produksi-sidebar-backdrop" id="produksi-sidebar-backdrop" aria-label="Tutup menu navigasi"></button>
    @include('produksi.partials.sidebar')
    <div class="produksi-shell">
        @include('produksi.partials.header')
        @yield('content')
    </div>

</body>
</html>
