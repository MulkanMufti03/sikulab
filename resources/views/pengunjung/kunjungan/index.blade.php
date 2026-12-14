@extends('pengunjung.sidebar')
@section('title', 'Riwayat Kunjungan')

@section('content')
<div class="section-header">
  <h1>Riwayat Kunjungan</h1>
  <div class="section-header-breadcrumb">
    <div class="breadcrumb-item"><a href="{{ route('pengunjung.dashboard') }}">Dashboard</a></div>
    <div class="breadcrumb-item active">Riwayat Kunjungan</div>
  </div>
</div>

<div class="section-body">
  <div class="card">
    <div class="card-header d-flex justify-content-between">
      <h4>Semua Kunjungan Saya</h4>
      <a href="{{ route('pengunjung.kunjungan.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Buat Kunjungan</a>
    </div>
    <div class="card-body">
      <ul class="nav nav-pills mb-3">
        @foreach([null => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai'] as $key => $label)
          <li class="nav-item">
            <a class="nav-link {{ ($status ?: null) === ($key ?: null) ? 'active' : '' }}"
               href="{{ route('pengunjung.kunjungan.index', $key ? ['status' => $key] : []) }}">{{ $label }}</a>
          </li>
        @endforeach
      </ul>

      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead class="thead-dark">
            <tr><th>Kode</th><th>Jadwal</th><th>Narapidana</th><th class="text-center">Status</th><th class="text-center" width="80">Aksi</th></tr>
          </thead>
          <tbody>
            @forelse($kunjungan as $k)
              <tr>
                <td><code>{{ $k->kode }}</code></td>
                <td>{{ $k->tanggal_kunjungan->isoFormat('ddd, D MMM Y') }}<br><small class="text-muted">{{ $k->jadwal->jam_kunjungan ?? '' }}</small></td>
                <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
                <td class="text-center">@include('pengunjung.kunjungan.badge', ['status' => $k->status])</td>
                <td class="text-center"><a href="{{ route('pengunjung.kunjungan.show', $k->id) }}" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a></td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>Tidak ada data kunjungan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center mt-3">
        <small class="text-muted">Menampilkan {{ $kunjungan->firstItem() ?? 0 }} - {{ $kunjungan->lastItem() ?? 0 }} dari {{ $kunjungan->total() }} data</small>
        {{ $kunjungan->links() }}
      </div>
    </div>
  </div>
</div>
@endsection