@extends('pengunjung.sidebar')
@section('title', 'Dashboard Pengunjung')

@section('content')
<div class="section-header">
  <h1>Dashboard</h1>
</div>

<div class="row">
  <div class="col-lg-4 col-md-6 col-sm-6 col-12">
    <div class="card card-statistic-1">
      <div class="card-icon bg-primary"><i class="fas fa-calendar-check"></i></div>
      <div class="card-wrap">
        <div class="card-header"><h4>Total Kunjungan</h4></div>
        <div class="card-body">{{ $total }}</div>
      </div>
    </div>
  </div>
  <div class="col-lg-4 col-md-6 col-sm-6 col-12">
    <div class="card card-statistic-1">
      <div class="card-icon bg-warning"><i class="fas fa-hourglass-half"></i></div>
      <div class="card-wrap">
        <div class="card-header"><h4>Menunggu Konfirmasi</h4></div>
        <div class="card-body">{{ $menunggu }}</div>
      </div>
    </div>
  </div>
  <div class="col-lg-4 col-md-6 col-sm-6 col-12">
    <div class="card card-statistic-1">
      <div class="card-icon bg-success"><i class="fas fa-check-circle"></i></div>
      <div class="card-wrap">
        <div class="card-header"><h4>Kunjungan Selesai</h4></div>
        <div class="card-body">{{ $selesai }}</div>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between">
        <h4>Kunjungan Mendatang</h4>
        <a href="{{ route('pengunjung.kunjungan.create') }}" class="btn btn-primary btn-sm">
          <i class="fas fa-plus"></i> Buat Kunjungan
        </a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped mb-0">
            <thead>
              <tr><th>Kode</th><th>Jadwal</th><th>Narapidana</th><th class="text-center">Status</th><th></th></tr>
            </thead>
            <tbody>
              @forelse($mendatang as $k)
                <tr>
                  <td><code>{{ $k->kode }}</code></td>
                  <td>{{ $k->tanggal_kunjungan->isoFormat('ddd, D MMM Y') }}<br><small class="text-muted">{{ $k->jadwal->jam_kunjungan ?? '' }}</small></td>
                  <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
                  <td class="text-center">@include('pengunjung.kunjungan.badge', ['status' => $k->status])</td>
                  <td><a href="{{ route('pengunjung.kunjungan.show', $k->id) }}" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kunjungan yang dijadwalkan. Pilih jadwal lewat tombol "Buat Kunjungan".</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header d-flex justify-content-between">
        <h4>Riwayat Terakhir</h4>
        <a href="{{ route('pengunjung.kunjungan.index') }}" class="btn btn-outline-primary btn-sm">Lihat semua</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped mb-0">
            <tbody>
              @forelse($riwayat as $k)
                <tr>
                  <td><code>{{ $k->kode }}</code></td>
                  <td>{{ $k->tanggal_kunjungan->isoFormat('D MMM Y') }}</td>
                  <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
                  <td class="text-center">@include('pengunjung.kunjungan.badge', ['status' => $k->status])</td>
                </tr>
              @empty
                <tr><td class="text-center text-muted py-4">Belum ada riwayat kunjungan.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><h4>Selamat Datang, {{ auth()->user()->name }}</h4></div>
      <div class="card-body">
        <p>Akun Anda sudah terdaftar di Lapas Kelas III Labuha. Anda tidak perlu mengisi data diri atau mengunggah KTP lagi, cukup pilih jadwal dan narapidana.</p>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h4>Narapidana yang Dapat Dikunjungi</h4></div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush">
          @foreach($pengunjung->napidana as $n)
            <li class="list-group-item">
              <strong>{{ $n->nama_lengkap }}</strong><br>
              <small class="text-muted">{{ $n->no_registrasi }} &middot; {{ $n->pivot->hubungan }}</small>
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection