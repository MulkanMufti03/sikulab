@extends($layout)
@section('title', 'Rekap Kunjungan')

@section('content')
<div class="section-header">
    <h1>Rekap Kunjungan</h1>
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active">
            <a href="{{ route('dashboard') }}">Dashboard</a>
        </div>
        <div class="breadcrumb-item">Rekap Kunjungan</div>
    </div>
</div>

<div class="section-body">
    <h2 class="section-title">Rekap Kunjungan Pengunjung</h2>
    <p class="section-lead">
        Periode {{ $dari->isoFormat('D MMMM Y') }} s.d. {{ $sampai->isoFormat('D MMMM Y') }}.
        Gunakan filter untuk mempersempit data, lalu unduh sebagai Excel atau PDF.
    </p>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Filter --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('rekap.index') }}">
                <div class="row">
                    <div class="form-group col-md-3">
                        <label>Dari tanggal</label>
                        <input type="date" name="dari" class="form-control" value="{{ $dari->toDateString() }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label>Sampai tanggal</label>
                        <input type="date" name="sampai" class="form-control" value="{{ $sampai->toDateString() }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua status</option>
                            @foreach ($statusList as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Sumber pendaftaran</label>
                        <select name="sumber" class="form-control">
                            <option value="">Semua</option>
                            <option value="akun"   {{ request('sumber') === 'akun' ? 'selected' : '' }}>Akun pengunjung</option>
                            <option value="publik" {{ request('sumber') === 'publik' ? 'selected' : '' }}>Pendaftaran publik</option>
                        </select>
                    </div>
                    <div class="form-group col-md-5">
                        <label>Narapidana</label>
                        <select name="napidana_id" class="form-control">
                            <option value="">Semua narapidana</option>
                            @foreach ($napi as $n)
                                <option value="{{ $n->id }}" {{ (string) request('napidana_id') === (string) $n->id ? 'selected' : '' }}>
                                    {{ $n->nama_lengkap }} ({{ $n->no_registrasi }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Cari</label>
                        <input type="text" name="q" class="form-control" placeholder="Nama, kode, NIK, no. HP"
                               value="{{ request('q') }}">
                    </div>
                    <div class="form-group col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary mr-2" type="submit"><i class="fas fa-filter"></i> Terapkan</button>
                        <a href="{{ route('rekap.index') }}" class="btn btn-secondary"><i class="fas fa-times"></i> Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="row">
        @php
            $kartu = [
                ['Total Kunjungan',     $ringkasan['total'],           'bg-primary', 'fa-calendar-check'],
                ['Pengunjung (NIK unik)', $ringkasan['pengunjung_unik'], 'bg-info',    'fa-users'],
                ['Menunggu',            $ringkasan['menunggu'],        'bg-warning', 'fa-hourglass-half'],
                ['Disetujui',           $ringkasan['disetujui'],       'bg-success', 'fa-check'],
                ['Selesai',             $ringkasan['selesai'],         'bg-primary', 'fa-flag-checkered'],
                ['Ditolak',             $ringkasan['ditolak'],         'bg-danger',  'fa-ban'],
            ];
        @endphp
        @foreach ($kartu as [$judul, $nilai, $warna, $ikon])
            <div class="col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon {{ $warna }}"><i class="fas {{ $ikon }}"></i></div>
                    <div class="card-wrap">
                        <div class="card-header"><h4>{{ $judul }}</h4></div>
                        <div class="card-body">{{ $nilai }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="text-muted small">{{ $ringkasan['dari_akun'] }} dari {{ $ringkasan['total'] }} kunjungan dibuat lewat akun pengunjung.</p>

    {{-- Rekap harian --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4>Rekap Harian</h4>
            <div>
                <a href="{{ route('rekap.excel', request()->query()) }}" class="btn btn-success btn-sm">
                    <i class="fas fa-file-excel"></i> Unduh Excel
                </a>
                <a href="{{ route('rekap.pdf', request()->query()) }}" class="btn btn-danger btn-sm">
                    <i class="fas fa-file-pdf"></i> Unduh PDF
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead class="thead-dark">
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Menunggu</th>
                            <th class="text-center">Disetujui</th>
                            <th class="text-center">Selesai</th>
                            <th class="text-center">Ditolak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($harian as $h)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($h->tanggal)->isoFormat('dddd, D MMM Y') }}</td>
                                <td class="text-center"><strong>{{ $h->total }}</strong></td>
                                <td class="text-center">{{ $h->menunggu }}</td>
                                <td class="text-center">{{ $h->disetujui }}</td>
                                <td class="text-center">{{ $h->selesai }}</td>
                                <td class="text-center">{{ $h->ditolak }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada kunjungan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Detail --}}
    <div class="card">
        <div class="card-header"><h4>Daftar Kunjungan</h4></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th>Kode</th>
                            <th>Jadwal</th>
                            <th>Pengunjung</th>
                            <th>Narapidana</th>
                            <th class="text-center">Sumber</th>
                            <th class="text-center">Status</th>
                            <th>Masuk / Keluar</th>
                            @if (auth()->user()->isPetugas())<th class="text-center" width="70">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kunjungan as $i => $k)
                            <tr>
                                <td class="text-center">{{ ($kunjungan->currentPage() - 1) * $kunjungan->perPage() + $i + 1 }}</td>
                                <td><code>{{ $k->kode }}</code></td>
                                <td>
                                    {{ $k->tanggal_kunjungan->isoFormat('ddd, D MMM Y') }}<br>
                                    <small class="text-muted">{{ $k->jadwal?->jam_kunjungan }}</small>
                                </td>
                                <td>
                                    {{ $k->nama }}<br>
                                    <small class="text-muted">{{ $k->hubungan }} &middot; {{ $k->no_hp }}</small><br>
                                    <small class="text-muted">NIK {{ $k->nik }}</small>
                                </td>
                                <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
                                <td class="text-center">
                                    @if ($k->pengunjung_id)
                                        <span class="badge badge-primary">Akun</span>
                                    @else
                                        <span class="badge badge-light">Publik</span>
                                    @endif
                                </td>
                                <td class="text-center">@include('pengunjung.kunjungan.badge', ['status' => $k->status])</td>
                                <td>
                                    <small>
                                        Masuk: {{ $k->waktu_masuk?->isoFormat('HH:mm') ?? '-' }}<br>
                                        Keluar: {{ $k->waktu_keluar?->isoFormat('HH:mm') ?? '-' }}
                                    </small>
                                </td>
                                @if (auth()->user()->isPetugas())
                                    <td class="text-center">
                                        <a href="{{ route('petugas.kunjungan.show', $k->id) }}" class="btn btn-info btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    Tidak ada data yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <small class="text-muted">
                    Menampilkan {{ $kunjungan->firstItem() ?? 0 }} - {{ $kunjungan->lastItem() ?? 0 }} dari {{ $kunjungan->total() }} data
                </small>
                {{ $kunjungan->links() }}
            </div>
        </div>
    </div>
</div>
@endsection