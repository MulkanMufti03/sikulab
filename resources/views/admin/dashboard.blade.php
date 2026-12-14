@extends('admin.sidebar')

@section('title', 'Dashboard Admin')

@section('content')
@php
    $fmt   = fn ($n) => number_format($n, 0, ',', '.');
    $jam   = now()->hour;
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $totalStatusBulanIni = array_sum($statusData);
    $napiTotal = max(1, $stat['napi_total']);
@endphp

<style>
  /* ===== Dashboard admin ===== */
  .dash-hero {
    position: relative; overflow: hidden; color: #fff;
    background: linear-gradient(120deg, #3b49c8 0%, #6777ef 55%, #8f9bf7 100%);
    border-radius: 18px; padding: 30px 34px; margin-bottom: 26px;
    box-shadow: 0 10px 30px rgba(103, 119, 239, .28);
  }
  .dash-hero:before, .dash-hero:after {
    content: ""; position: absolute; border-radius: 50%; background: rgba(255,255,255,.08); pointer-events: none;
  }
  .dash-hero:before { width: 260px; height: 260px; right: -60px; top: -110px; }
  .dash-hero:after  { width: 160px; height: 160px; right: 150px; bottom: -90px; }
  .dash-hero > * { position: relative; z-index: 1; }
  .dash-hero .tgl { font-size: 13px; opacity: .85; letter-spacing: .03em; }
  .dash-hero h2 { font-size: 26px; font-weight: 800; margin: 4px 0 6px; color: #fff; }
  .dash-hero p { opacity: .9; margin-bottom: 18px; max-width: 620px; }
  .dash-chip {
    display: inline-flex; align-items: center; background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.22); border-radius: 999px;
    padding: 6px 14px; font-size: 13px; margin: 0 8px 8px 0; color: #fff;
  }
  .dash-chip i { margin-right: 7px; }
  .dash-hero .btn-light { font-weight: 700; border-radius: 10px; color: #3b49c8; }

  .dash-stat {
    background: #fff; border-radius: 16px; padding: 20px 22px; height: 100%;
    display: flex; align-items: center;
    box-shadow: 0 2px 14px rgba(30, 40, 90, .07); transition: transform .15s, box-shadow .15s;
  }
  .dash-stat:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(30, 40, 90, .12); }
  .dash-stat .ico {
    flex: 0 0 54px; width: 54px; height: 54px; border-radius: 15px; margin-right: 16px;
    display: flex; align-items: center; justify-content: center; font-size: 21px;
  }
  .ico-primary { background: rgba(103,119,239,.13); color: #6777ef; }
  .ico-success { background: rgba(71,195,99,.14);  color: #2fa84f; }
  .ico-warning { background: rgba(255,164,38,.16); color: #e8890c; }
  .ico-danger  { background: rgba(252,84,75,.13);  color: #e0382f; }
  .ico-info    { background: rgba(58,186,244,.15); color: #1e9bd6; }
  .dash-stat .lbl { font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #9aa5ad; }
  .dash-stat .val { font-size: 30px; font-weight: 800; line-height: 1.1; color: #2d3748; font-variant-numeric: tabular-nums; }
  .dash-stat .sub { font-size: 12px; color: #8a96a0; margin-top: 3px; }
  .trend { font-weight: 700; font-size: 12px; border-radius: 999px; padding: 1px 8px; margin-right: 4px; }
  .trend-up   { background: rgba(71,195,99,.15);  color: #2fa84f; }
  .trend-down { background: rgba(252,84,75,.13);  color: #e0382f; }
  .trend-flat { background: #eef0f3; color: #6c757d; }

  .dash-card { border-radius: 16px; box-shadow: 0 2px 14px rgba(30, 40, 90, .07); margin-bottom: 26px; }
  .dash-card .card-header { border-bottom: 1px solid #f0f2f5; min-height: 62px; }
  .dash-card .card-header h4 { font-size: 15px; font-weight: 800; color: #2d3748; }
  .chart-box { position: relative; height: 300px; }
  .chart-box.sm { height: 240px; }
  .empty-state { text-align: center; color: #9aa5ad; padding: 34px 10px; }
  .empty-state i { font-size: 30px; margin-bottom: 10px; display: block; opacity: .6; }

  .kuota-item + .kuota-item { margin-top: 18px; }
  .kuota-item .jam { font-weight: 800; color: #2d3748; }
  .kuota-item .meta { font-size: 12px; color: #8a96a0; }
  .kuota-bar { height: 8px; border-radius: 99px; background: #eef0f6; overflow: hidden; margin-top: 7px; }
  .kuota-bar > span { display: block; height: 100%; border-radius: 99px; }

  .rank-item { display: flex; align-items: center; padding: 10px 0; }
  .rank-item + .rank-item { border-top: 1px dashed #edf0f4; }
  .rank-no {
    width: 30px; height: 30px; border-radius: 9px; background: rgba(103,119,239,.12); color: #6777ef;
    font-weight: 800; display: flex; align-items: center; justify-content: center; margin-right: 12px; flex: 0 0 30px;
  }
  .rank-item .nm { font-weight: 700; color: #2d3748; line-height: 1.25; }
  .rank-item .rg { font-size: 12px; color: #8a96a0; }

  .quick-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .quick-tile {
    display: block; border-radius: 14px; padding: 16px 14px; text-align: left; color: #2d3748;
    background: #f7f8fc; border: 1px solid #eef0f6; transition: all .15s; text-decoration: none;
  }
  .quick-tile:hover { background: #fff; border-color: #6777ef; color: #2d3748; transform: translateY(-2px);
                      box-shadow: 0 6px 16px rgba(103,119,239,.18); text-decoration: none; }
  .quick-tile i { font-size: 18px; margin-bottom: 8px; display: block; }
  .quick-tile strong { display: block; font-size: 13px; }
  .quick-tile small { color: #8a96a0; }

  .mini-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 13px; }
  .mini-row + .mini-row { border-top: 1px dashed #edf0f4; }
  .mini-row b { color: #2d3748; font-variant-numeric: tabular-nums; }

  .legend-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 6px; }
  .tbl-modern th { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #9aa5ad; border-top: 0; }
  .tbl-modern td { vertical-align: middle; }
</style>

{{-- Pesan sukses/error --}}
@if(session('success'))
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
@endif
@if(session('error'))
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ session('error') }}
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
  </div>
@endif

<div class="section-header">
  <h1>Dashboard Admin</h1>
</div>

{{-- ===== Hero ===== --}}
<div class="dash-hero">
  <div class="tgl"><i class="far fa-calendar-alt mr-1"></i> {{ now()->isoFormat('dddd, D MMMM Y') }}</div>
  <h2>{{ $salam }}, {{ auth()->user()->name }}</h2>
  <p>Pantau kunjungan, kuota jadwal, dan data narapidana Lapas Kelas III Labuha dalam satu tampilan.</p>
  <div>
    <span class="dash-chip"><i class="fas fa-door-open"></i> {{ $fmt($stat['hari_ini']) }} kunjungan hari ini</span>
    <span class="dash-chip"><i class="fas fa-hourglass-half"></i> {{ $fmt($stat['menunggu']) }} menunggu verifikasi</span>
    <span class="dash-chip"><i class="fas fa-calendar-check"></i> {{ $fmt($stat['jadwal_aktif']) }} jadwal aktif</span>
  </div>
  <a href="{{ route('rekap.index') }}" class="btn btn-light mt-2"><i class="fas fa-clipboard-list mr-1"></i> Lihat Rekap Kunjungan</a>
</div>

{{-- ===== Kartu statistik ===== --}}
<div class="row mb-4">
  <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
    <div class="dash-stat">
      <div class="ico ico-primary"><i class="fas fa-door-open"></i></div>
      <div>
        <div class="lbl">Kunjungan Hari Ini</div>
        <div class="val">{{ $fmt($stat['hari_ini']) }}</div>
        <div class="sub">{{ $fmt($stat['menunggu']) }} menunggu verifikasi</div>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
    <div class="dash-stat">
      <div class="ico ico-success"><i class="fas fa-chart-line"></i></div>
      <div>
        <div class="lbl">Kunjungan Bulan Ini</div>
        <div class="val">{{ $fmt($stat['bulan_ini']) }}</div>
        <div class="sub">
          @if (is_null($stat['perubahan']))
            <span class="trend trend-flat">baru</span> belum ada data bulan lalu
          @elseif ($stat['perubahan'] > 0)
            <span class="trend trend-up"><i class="fas fa-arrow-up"></i> {{ $stat['perubahan'] }}%</span> dari bulan lalu
          @elseif ($stat['perubahan'] < 0)
            <span class="trend trend-down"><i class="fas fa-arrow-down"></i> {{ abs($stat['perubahan']) }}%</span> dari bulan lalu
          @else
            <span class="trend trend-flat">0%</span> sama dengan bulan lalu
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
    <div class="dash-stat">
      <div class="ico ico-danger"><i class="fas fa-balance-scale"></i></div>
      <div>
        <div class="lbl">Total Narapidana</div>
        <div class="val">{{ $fmt($stat['napi_total']) }}</div>
        <div class="sub">{{ $fmt($stat['napi_aktif']) }} berstatus aktif</div>
      </div>
    </div>
  </div>

  <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
    <div class="dash-stat">
      <div class="ico ico-info"><i class="fas fa-user-friends"></i></div>
      <div>
        <div class="lbl">Akun Pengunjung</div>
        <div class="val">{{ $fmt($stat['akun_pengunjung']) }}</div>
        <div class="sub">{{ $fmt($stat['akun_petugas']) }} akun petugas</div>
      </div>
    </div>
  </div>
</div>

{{-- ===== Grafik ===== --}}
<div class="row">
  <div class="col-lg-8">
    <div class="card dash-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4>Tren Kunjungan {{ count($trenData) }} Hari Terakhir</h4>
        <span class="text-muted small">Total: <b>{{ $fmt(array_sum($trenData)) }}</b></span>
      </div>
      <div class="card-body">
        <div class="chart-box"><canvas id="chartTren"></canvas></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card dash-card">
      <div class="card-header"><h4>Status Kunjungan Bulan Ini</h4></div>
      <div class="card-body">
        @if ($totalStatusBulanIni > 0)
          <div class="chart-box sm"><canvas id="chartStatus"></canvas></div>
          <div class="mt-3">
            <div class="d-flex justify-content-between small mb-1">
              <span class="text-muted">Dibuat lewat akun pengunjung</span>
              <b>{{ $persenAkun }}%</b>
            </div>
            <div class="kuota-bar"><span style="width: {{ $persenAkun }}%; background:#6777ef"></span></div>
            <div class="small text-muted mt-1">{{ $fmt($dariAkun) }} dari {{ $fmt($stat['bulan_ini']) }} kunjungan</div>
          </div>
        @else
          <div class="empty-state"><i class="fas fa-chart-pie"></i>Belum ada kunjungan bulan ini.</div>
        @endif
      </div>
    </div>
  </div>
</div>

{{-- ===== Jadwal hari ini & kunjungan terbaru ===== --}}
<div class="row">
  <div class="col-lg-5">
    <div class="card dash-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4>Jadwal Hari Ini <span class="text-muted font-weight-normal">({{ $namaHari }})</span></h4>
        <a href="{{ route('jadwal.index') }}" class="btn btn-outline-primary btn-sm">Kelola</a>
      </div>
      <div class="card-body">
        @forelse ($jadwalHariIni as $j)
          @php
            $warna = $j->persen >= 90 ? '#fc544b' : ($j->persen >= 60 ? '#ffa426' : '#47c363');
          @endphp
          <div class="kuota-item">
            <div class="d-flex justify-content-between align-items-baseline">
              <span class="jam">{{ $j->jam_kunjungan }}</span>
              <span class="meta"><b style="color:{{ $warna }}">{{ $j->terpakai }}</b> / {{ $j->kuota }} terisi</span>
            </div>
            <div class="kuota-bar"><span style="width: {{ $j->persen }}%; background: {{ $warna }}"></span></div>
            @if ($j->keterangan)<div class="meta mt-1">{{ $j->keterangan }}</div>@endif
          </div>
        @empty
          <div class="empty-state">
            <i class="far fa-calendar-times"></i>
            Tidak ada jadwal aktif untuk hari {{ $namaHari }}.
          </div>
        @endforelse
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card dash-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4>Pendaftaran Kunjungan Terbaru</h4>
        <a href="{{ route('rekap.index') }}" class="btn btn-outline-primary btn-sm">Semua</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table tbl-modern mb-0">
            <thead>
              <tr><th class="pl-4">Pengunjung</th><th>Narapidana</th><th>Jadwal</th><th class="text-center pr-4">Status</th></tr>
            </thead>
            <tbody>
              @forelse ($terbaru as $k)
                @php
                  $badge = match ($k->status) {
                    'menunggu'  => 'badge-warning',
                    'disetujui' => 'badge-success',
                    'ditolak'   => 'badge-danger',
                    'selesai'   => 'badge-info',
                    default     => 'badge-light',
                  };
                @endphp
                <tr>
                  <td class="pl-4">
                    <strong>{{ $k->nama }}</strong><br>
                    <small class="text-muted"><code>{{ $k->kode }}</code> &middot; {{ $k->created_at->diffForHumans() }}</small>
                  </td>
                  <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
                  <td>
                    {{ $k->tanggal_kunjungan->isoFormat('D MMM Y') }}<br>
                    <small class="text-muted">{{ $k->jadwal?->jam_kunjungan }}</small>
                  </td>
                  <td class="text-center pr-4"><span class="badge {{ $badge }}">{{ ucfirst($k->status) }}</span></td>
                </tr>
              @empty
                <tr><td colspan="4"><div class="empty-state"><i class="fas fa-inbox"></i>Belum ada pendaftaran kunjungan.</div></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ===== Baris bawah ===== --}}
<div class="row">
  <div class="col-lg-4">
    <div class="card dash-card">
      <div class="card-header"><h4>Narapidana Paling Sering Dikunjungi</h4></div>
      <div class="card-body pt-2">
        @forelse ($topNapi as $i => $t)
          <div class="rank-item">
            <div class="rank-no">{{ $i + 1 }}</div>
            <div class="flex-grow-1">
              <div class="nm">{{ $t->napidana->nama_lengkap ?? '-' }}</div>
              <div class="rg">{{ $t->napidana->no_registrasi ?? '' }}</div>
            </div>
            <span class="badge badge-primary">{{ $t->total }}x</span>
          </div>
        @empty
          <div class="empty-state"><i class="fas fa-user-clock"></i>Belum ada data bulan ini.</div>
        @endforelse
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card dash-card">
      <div class="card-header"><h4>Komposisi Narapidana</h4></div>
      <div class="card-body">
        @php
          $komposisi = [
            'Aktif'     => '#47c363',
            'Bebas'     => '#6777ef',
            'Meninggal' => '#8a96a0',
          ];
        @endphp
        @foreach ($komposisi as $label => $warna)
          @php $n = (int) ($napiPerStatus[$label] ?? 0); $p = (int) round($n / $napiTotal * 100); @endphp
          <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
              <span><span class="legend-dot" style="background: {{ $warna }}"></span>{{ $label }}</span>
              <b>{{ $fmt($n) }} <span class="text-muted font-weight-normal">({{ $p }}%)</span></b>
            </div>
            <div class="kuota-bar"><span style="width: {{ $p }}%; background: {{ $warna }}"></span></div>
          </div>
        @endforeach
        <a href="{{ route('manajemennapi.index') }}" class="btn btn-outline-primary btn-sm btn-block mt-3">Kelola Data Narapidana</a>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card dash-card">
      <div class="card-header"><h4>Aksi Cepat</h4></div>
      <div class="card-body">
        <div class="quick-grid">
          <a href="{{ route('manajemenakun.tambah') }}" class="quick-tile">
            <i class="fas fa-user-plus text-primary"></i><strong>Tambah Petugas</strong><small>Buat akun baru</small>
          </a>
          <a href="{{ route('manajemennapi.tambah') }}" class="quick-tile">
            <i class="fas fa-address-book text-danger"></i><strong>Tambah Narapidana</strong><small>Data baru</small>
          </a>
          <a href="{{ route('jadwal.create') }}" class="quick-tile">
            <i class="fas fa-calendar-plus text-success"></i><strong>Atur Jadwal</strong><small>Hari, jam, kuota</small>
          </a>
          <a href="{{ route('rekap.index') }}" class="quick-tile">
            <i class="fas fa-file-export text-warning"></i><strong>Rekap & Unduh</strong><small>Excel / PDF</small>
          </a>
        </div>

        <div class="mt-3">
          <div class="mini-row"><span class="text-muted">Akun petugas</span><b>{{ $fmt($stat['akun_petugas']) }}</b></div>
          <div class="mini-row"><span class="text-muted">Akun pengunjung</span><b>{{ $fmt($stat['akun_pengunjung']) }}</b></div>
          <div class="mini-row"><span class="text-muted">Jadwal aktif</span><b>{{ $fmt($stat['jadwal_aktif']) }}</b></div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;

  Chart.defaults.font.family = "'Nunito', 'Segoe UI', sans-serif";
  Chart.defaults.color = '#8a96a0';

  // ---- Tren kunjungan ----
  var elTren = document.getElementById('chartTren');
  if (elTren) {
    var ctx = elTren.getContext('2d');
    var grad = ctx.createLinearGradient(0, 0, 0, 300);
    grad.addColorStop(0, 'rgba(103,119,239,.35)');
    grad.addColorStop(1, 'rgba(103,119,239,0)');

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($trenLabel),
        datasets: [{
          label: 'Kunjungan',
          data: @json($trenData),
          borderColor: '#6777ef',
          backgroundColor: grad,
          fill: true,
          tension: .38,
          borderWidth: 2.5,
          pointRadius: 3.5,
          pointHoverRadius: 6,
          pointBackgroundColor: '#fff',
          pointBorderColor: '#6777ef',
          pointBorderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: { backgroundColor: '#2d3748', padding: 10, cornerRadius: 8, displayColors: false }
        },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(0,0,0,.05)' }, border: { display: false } },
          x: { grid: { display: false }, border: { display: false } }
        }
      }
    });
  }

  // ---- Status kunjungan (doughnut) ----
  var elStatus = document.getElementById('chartStatus');
  if (elStatus) {
    new Chart(elStatus, {
      type: 'doughnut',
      data: {
        labels: ['Menunggu', 'Disetujui', 'Selesai', 'Ditolak'],
        datasets: [{
          data: @json($statusData),
          backgroundColor: ['#ffa426', '#47c363', '#6777ef', '#fc544b'],
          borderWidth: 3,
          borderColor: '#fff',
          hoverOffset: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '66%',
        plugins: {
          legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 14 } },
          tooltip: { backgroundColor: '#2d3748', padding: 10, cornerRadius: 8 }
        }
      }
    });
  }
})();
</script>
@endpush