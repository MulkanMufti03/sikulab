@extends('pengunjung.sidebar')
@section('title', 'Profil Saya')

@section('content')
<div class="section-header">
  <h1>Profil Saya</h1>
  <div class="section-header-breadcrumb">
    <div class="breadcrumb-item"><a href="{{ route('pengunjung.dashboard') }}">Dashboard</a></div>
    <div class="breadcrumb-item active">Profil</div>
  </div>
</div>

<div class="section-body">
  <div class="row">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header"><h4>Data Akun</h4></div>
        <div class="card-body">
          <table class="table table-borderless mb-2">
            <tr><th width="130">Nama</th><td>{{ $user->name }}</td></tr>
            <tr><th>Email</th><td>{{ $user->email }}</td></tr>
            <tr><th>NIK</th><td>{{ $pengunjung->nik }}</td></tr>
            <tr><th>No. HP</th><td>{{ $pengunjung->no_hp }}</td></tr>
            <tr><th>Alamat</th><td>{{ $pengunjung->alamat ?: '-' }}</td></tr>
          </table>
          <small class="text-muted">Untuk mengubah data di atas, hubungi petugas lapas.</small>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-header"><h4>Ganti Password</h4></div>
        <div class="card-body">
          <form action="{{ route('pengunjung.profil.password') }}" method="POST">
            @csrf @method('PUT')

            <div class="form-group">
              <label>Password Lama</label>
              <input type="password" name="password_lama" class="form-control @error('password_lama') is-invalid @enderror" required>
              @error('password_lama') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
              <label>Password Baru <small class="text-muted">(minimal 8 karakter)</small></label>
              <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
              @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
              <label>Ulangi Password Baru</label>
              <input type="password" name="password_confirmation" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection