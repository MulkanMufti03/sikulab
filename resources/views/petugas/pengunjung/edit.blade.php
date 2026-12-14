@extends('petugas.sidebar')
@section('title', 'Ubah Akun Pengunjung')

@section('content')
<div class="section-header">
    <h1>Ubah Akun Pengunjung</h1>
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('petugas.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('petugas.pengunjung.index') }}">Akun Pengunjung</a></div>
        <div class="breadcrumb-item active">Ubah</div>
    </div>
</div>
<div class="section-body">
    <div class="card">
        <div class="card-header"><h4>{{ $pengunjung->user->name }}</h4></div>
        <div class="card-body">
            @include('petugas.pengunjung.form', ['action' => route('petugas.pengunjung.update', $pengunjung->id), 'method' => 'PUT'])
        </div>
    </div>
</div>
@endsection