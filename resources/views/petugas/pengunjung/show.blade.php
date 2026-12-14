@extends('petugas.sidebar')
@section('title', 'Detail Pengunjung')

@section('content')
<div class="section-header">
    <h1>Detail Pengunjung</h1>
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('petugas.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('petugas.pengunjung.index') }}">Akun Pengunjung</a></div>
        <div class="breadcrumb-item active">Detail</div>
    </div>
</div>

<div class="section-body">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible show fade"><div class="alert-body">
            <button class="close" data-dismiss="alert"><span>&times;</span></button>{{ session('success') }}
        </div></div>
    @endif

    {{-- Kredensial: hanya muncul sekali setelah akun dibuat / password direset --}}
    @if(session('kredensial'))
        <div class="card card-warning">
            <div class="card-header"><h4>Data Login Pengunjung</h4></div>
            <div class="card-body">
                <p>Berikan data berikut kepada pengunjung. <strong>Password hanya ditampilkan sekali</strong> dan tidak bisa dilihat lagi setelah halaman ini ditutup.</p>
                <table class="table table-sm table-bordered w-auto mb-3">
                    <tr><th>Email</th><td>{{ session('kredensial.email') }}</td></tr>
                    <tr><th>Password</th><td><code class="h6">{{ session('kredensial.password') }}</code></td></tr>
                    <tr><th>Alamat login</th><td>{{ route('auth.login') }}</td></tr>
                </table>
                <button class="btn btn-light" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
                <small class="text-muted ml-2">Pengunjung disarankan segera mengganti password setelah login pertama.</small>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h4>{{ $pengunjung->user->name }}</h4>
                    <div>
                        <a href="{{ route('petugas.pengunjung.edit', $pengunjung->id) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Ubah</a>
                        <form action="{{ route('petugas.pengunjung.reset', $pengunjung->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Reset password akun ini? Password lama tidak berlaku lagi.')">
                            @csrf @method('PATCH')
                            <button class="btn btn-outline-dark btn-sm"><i class="fas fa-key"></i> Reset Password</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr><th width="150">Email</th><td>{{ $pengunjung->user->email }}</td></tr>
                        <tr><th>NIK</th><td>{{ $pengunjung->nik }}</td></tr>
                        <tr><th>No. HP</th><td>{{ $pengunjung->no_hp }}</td></tr>
                        <tr><th>Alamat</th><td>{{ $pengunjung->alamat ?: '-' }}</td></tr>
                        <tr><th>Dibuat oleh</th><td>{{ $pengunjung->pembuat->name ?? '-' }}, {{ $pengunjung->created_at->isoFormat('D MMM Y') }}</td></tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Narapidana yang Boleh Dikunjungi</h4></div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead><tr><th>Nama</th><th>No. Registrasi</th><th>Hubungan</th></tr></thead>
                        <tbody>
                            @foreach($pengunjung->napidana as $n)
                                <tr><td>{{ $n->nama_lengkap }}</td><td>{{ $n->no_registrasi }}</td><td>{{ $n->pivot->hubungan }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h4>Riwayat Kunjungan Terakhir</h4></div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead><tr><th>Kode</th><th>Tanggal</th><th>Narapidana</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($riwayat as $k)
                                <tr>
                                    <td><a href="{{ route('petugas.kunjungan.show', $k->id) }}"><code>{{ $k->kode }}</code></a></td>
                                    <td>{{ $k->tanggal_kunjungan->isoFormat('D MMM Y') }}<br><small class="text-muted">{{ $k->jadwal->jam_kunjungan ?? '' }}</small></td>
                                    <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
                                    <td>@include('pengunjung.kunjungan.badge', ['status' => $k->status])</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada kunjungan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header"><h4>Foto KTP</h4></div>
                <div class="card-body text-center">
                    <img src="{{ route('petugas.pengunjung.ktp', $pengunjung->id) }}" class="img-fluid img-thumbnail" alt="Foto KTP">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection