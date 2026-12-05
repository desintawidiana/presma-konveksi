@extends('layout.cs')

@section('title', 'Notifikasi | Presma Konveksi')

@section('content')
<main class="cs-main nf-wrap w-full min-w-0 pt-20 px-space-xl py-space-lg bg-surface min-h-screen">
    <div class="max-w-[1720px] mx-auto w-full">
        @include('partials.notifikasi-halaman', [
            'peran' => 'CS',
            'deskripsi' => 'Pantau pesanan baru, pembayaran, deadline, dan pesanan yang siap diserahkan.',
        ])
    </div>
</main>
@endsection
