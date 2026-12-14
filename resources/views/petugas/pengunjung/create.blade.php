@extends('petugas.sidebar')
@section('title', 'Buat Akun Pengunjung')

@section('content')
<div class="section-header">
    <h1>Buat Akun Pengunjung</h1>
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('petugas.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('petugas.pengunjung.index') }}">Akun Pengunjung</a></div>
        <div class="breadcrumb-item active">Buat</div>
    </div>
</div>
<div class="section-body">
    <div class="card">
        <div class="card-header"><h4>Data Pengunjung</h4></div>
        <div class="card-body">
            <p class="text-muted">Isi password sendiri atau klik "Buat Acak". Password disimpan terenkripsi (hash), jadi hanya tampil sekali setelah akun tersimpan untuk diberikan ke pengunjung.</p>
            @include('petugas.pengunjung.form', ['action' => route('petugas.pengunjung.store'), 'method' => 'POST'])
        </div>
    </div>
</div>
@endsection