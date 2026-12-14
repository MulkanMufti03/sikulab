@extends('petugas.sidebar')
@section('title', 'Akun Pengunjung')

@section('content')
<div class="section-header">
    <h1>Akun Pengunjung</h1>
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="{{ route('petugas.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item">Akun Pengunjung</div>
    </div>
</div>

<div class="section-body">
    <h2 class="section-title">Akun Pengunjung Lapas</h2>
    <p class="section-lead">Buatkan akun untuk keluarga/kerabat narapidana agar tidak perlu mendaftar ulang setiap berkunjung.</p>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible show fade"><div class="alert-body">
            <button class="close" data-dismiss="alert"><span>&times;</span></button>{{ session('success') }}
        </div></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible show fade"><div class="alert-body">
            <button class="close" data-dismiss="alert"><span>&times;</span></button>{{ session('error') }}
        </div></div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4>Daftar Akun</h4>
            <a href="{{ route('petugas.pengunjung.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Buat Akun Pengunjung
            </a>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('petugas.pengunjung.index') }}" class="mb-3">
                <div class="row">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="text" name="q" class="form-control"
                                   placeholder="Cari nama, email, NIK, atau no. HP..." value="{{ request('q') }}">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </div>
                    @if(request('q'))
                        <div class="col-md-2">
                            <a href="{{ route('petugas.pengunjung.index') }}" class="btn btn-secondary btn-block">
                                <i class="fas fa-times"></i> Reset
                            </a>
                        </div>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th>Pengunjung</th>
                            <th>NIK</th>
                            <th>Narapidana yang Dikunjungi</th>
                            <th class="text-center" width="170">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pengunjung as $i => $p)
                            <tr>
                                <td class="text-center">{{ ($pengunjung->currentPage() - 1) * $pengunjung->perPage() + $i + 1 }}</td>
                                <td>
                                    {{ $p->user->name }}<br>
                                    <small class="text-muted">{{ $p->user->email }} &middot; {{ $p->no_hp }}</small>
                                </td>
                                <td>{{ $p->nik }}</td>
                                <td>
                                    @foreach($p->napidana as $n)
                                        <span class="badge badge-light">{{ $n->nama_lengkap }} ({{ $n->pivot->hubungan }})</span>
                                    @endforeach
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('petugas.pengunjung.show', $p->id) }}" class="btn btn-info btn-sm" title="Detail"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('petugas.pengunjung.edit', $p->id) }}" class="btn btn-warning btn-sm" title="Ubah"><i class="fas fa-edit"></i></a>
                                    <form action="{{ route('petugas.pengunjung.destroy', $p->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus akun {{ e($p->user->name) }}? Riwayat kunjungan tetap tersimpan.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" title="Hapus"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    Belum ada akun pengunjung.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <small class="text-muted">
                    Menampilkan {{ $pengunjung->firstItem() ?? 0 }} - {{ $pengunjung->lastItem() ?? 0 }} dari {{ $pengunjung->total() }} data
                </small>
                {{ $pengunjung->links() }}
            </div>
        </div>
    </div>
</div>
@endsection