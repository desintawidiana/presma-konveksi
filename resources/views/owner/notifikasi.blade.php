@extends('layout.owner')
@section('title', 'Notifikasi | Owner')
@section('content')
<main class="owner-main nf-wrap">
    @include('partials.notifikasi-halaman', [
        'peran' => 'OWNER',
        'deskripsi' => 'Informasi penting terkait deadline, pesanan selesai, stok bahan, dan pengajuan pembelian.',
    ])
</main>
@endsection
