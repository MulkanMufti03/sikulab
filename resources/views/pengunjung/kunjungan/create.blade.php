@extends('pengunjung.sidebar')
@section('title', 'Buat Kunjungan')

@section('content')
<div class="section-header">
  <h1>Buat Kunjungan</h1>
  <div class="section-header-breadcrumb">
    <div class="breadcrumb-item"><a href="{{ route('pengunjung.dashboard') }}">Dashboard</a></div>
    <div class="breadcrumb-item active">Buat Kunjungan</div>
  </div>
</div>

<div class="section-body">
  <div class="row">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h4>Pilih Jadwal & Narapidana</h4></div>
        <div class="card-body">

          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
          @endif

          <form action="{{ route('pengunjung.kunjungan.store') }}" method="POST">
            @csrf

            <label class="font-weight-bold">Jadwal Kunjungan</label>
            <div class="list-group mb-3">
              @forelse($slots as $s)
                @php $penuh = $s->sisa <= 0; @endphp
                <label class="list-group-item d-flex align-items-start {{ $penuh ? 'text-muted' : '' }}" style="cursor: {{ $penuh ? 'not-allowed' : 'pointer' }}">
                  <input type="radio" name="slot" value="{{ $s->key }}" class="mt-1 mr-3"
                         {{ old('slot') === $s->key ? 'checked' : '' }} {{ $penuh ? 'disabled' : '' }} required>
                  <span>
                    <strong class="d-block">{{ $s->tanggal->isoFormat('dddd, D MMMM Y') }}</strong>
                    Pukul {{ $s->jadwal->jam_kunjungan }}
                    <small class="d-block text-muted">
                      {{ $penuh ? 'Kuota penuh' : 'Sisa kuota ' . $s->sisa . ' orang' }}
                      @if($s->jadwal->keterangan) &middot; {{ $s->jadwal->keterangan }} @endif
                    </small>
                  </span>
                </label>
              @empty
                <div class="list-group-item text-muted">Belum ada jadwal kunjungan dalam beberapa hari ke depan.</div>
              @endforelse
            </div>

            <div class="form-group">
              <label class="font-weight-bold">Narapidana yang Dikunjungi</label>
              <select name="napidana_id" class="form-control @error('napidana_id') is-invalid @enderror" required>
                <option value="">-- Pilih --</option>
                @foreach($pengunjung->napidana as $n)
                  <option value="{{ $n->id }}" {{ old('napidana_id') == $n->id ? 'selected' : '' }}>
                    {{ $n->nama_lengkap }} ({{ $n->pivot->hubungan }})
                  </option>
                @endforeach
              </select>
            </div>

            <button type="submit" class="btn btn-primary btn-block" {{ count($slots) ? '' : 'disabled' }}>
              Daftarkan Kunjungan
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header"><h4>Data Anda</h4></div>
        <div class="card-body">
          <p class="mb-1"><strong>{{ auth()->user()->name }}</strong></p>
          <p class="mb-1 text-muted">NIK {{ $pengunjung->nik }}</p>
          <p class="mb-3 text-muted">{{ $pengunjung->no_hp }}</p>
          <small class="text-muted">Data dan foto KTP diambil dari akun Anda. Jika ada yang salah, minta petugas untuk memperbaruinya.</small>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection