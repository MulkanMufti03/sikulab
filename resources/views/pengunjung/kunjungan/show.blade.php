@extends('pengunjung.sidebar')
@section('title', 'Detail Kunjungan')

@section('content')
<div class="section-header">
  <h1>Detail Kunjungan</h1>
  <div class="section-header-breadcrumb">
    <div class="breadcrumb-item"><a href="{{ route('pengunjung.dashboard') }}">Dashboard</a></div>
    <div class="breadcrumb-item"><a href="{{ route('pengunjung.kunjungan.index') }}">Riwayat Kunjungan</a></div>
    <div class="breadcrumb-item active">{{ $kunjungan->kode }}</div>
  </div>
</div>

<div class="section-body">
  <div class="row">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header d-flex justify-content-between">
          <h4>Kode Kunjungan: <code class="h5">{{ $kunjungan->kode }}</code></h4>
          @include('pengunjung.kunjungan.badge', ['status' => $kunjungan->status])
        </div>
        <div class="card-body">
          @if($kunjungan->status === 'ditolak')
            <div class="alert alert-danger"><strong>Alasan penolakan:</strong> {{ $kunjungan->alasan_penolakan }}</div>
          @elseif($kunjungan->status === 'disetujui')
            <div class="alert alert-success">Kunjungan disetujui. Tunjukkan kode di atas kepada petugas saat tiba di lapas.</div>
          @elseif($kunjungan->status === 'menunggu')
            <div class="alert alert-warning">Menunggu konfirmasi petugas.</div>
          @endif

          <table class="table table-borderless mb-0">
            <tr><th width="170">Tanggal</th><td>{{ $kunjungan->tanggal_kunjungan->isoFormat('dddd, D MMMM Y') }}</td></tr>
            <tr><th>Jam</th><td>{{ $kunjungan->jadwal->jam_kunjungan ?? '-' }}</td></tr>
            <tr><th>Narapidana</th><td>{{ $kunjungan->napidana->nama_lengkap ?? '-' }}</td></tr>
            <tr><th>Hubungan</th><td>{{ $kunjungan->hubungan }}</td></tr>
            <tr><th>Masuk</th><td>{{ $kunjungan->waktu_masuk?->isoFormat('D MMM Y, HH:mm') ?? '-' }}</td></tr>
            <tr><th>Keluar</th><td>{{ $kunjungan->waktu_keluar?->isoFormat('D MMM Y, HH:mm') ?? '-' }}</td></tr>
            <tr><th>Didaftarkan</th><td>{{ $kunjungan->created_at->isoFormat('D MMM Y, HH:mm') }}</td></tr>
          </table>
        </div>
      </div>
      <a href="{{ route('pengunjung.kunjungan.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
  </div>
</div>
@endsection