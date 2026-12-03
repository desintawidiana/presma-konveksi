@extends('layout.produksi')
@section('title', 'Notifikasi Produksi | Presma Operations')
@section('breadcrumb', 'Notifikasi')
@section('content')
<main class="produksi-main nf-wrap">
    @include('partials.notifikasi-halaman', [
        'peran' => 'PRODUKSI',
        'deskripsi' => 'Informasi revisi QC, deadline pesanan, dan stok bahan yang menipis.',
    ])
</main>
@endsection
