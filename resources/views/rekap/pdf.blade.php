<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Rekap Kunjungan</title>
  <style>
    @page { margin: 28px 30px 40px 30px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8px; color: #111; }
    h1 { font-size: 14px; margin: 0 0 2px; }
    h2 { font-size: 10px; margin: 14px 0 4px; }
    .sub { color: #444; font-size: 9px; margin-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #888; padding: 3px 4px; text-align: left; vertical-align: top; }
    th { background: #343a40; color: #fff; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    .c { text-align: center; }
    .ringkasan td { border: 0; padding: 1px 12px 1px 0; font-size: 9px; width: auto; }
    .ttd { width: 100%; margin-top: 26px; page-break-inside: avoid; }
    .ttd td { border: 0; text-align: center; width: 50%; }
    .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 8px; color: #666; text-align: right; }
    .halaman:before { content: "Halaman " counter(page); }
  </style>
</head>
<body>
  <div class="footer"><span class="halaman"></span></div>

  <h1>Rekap Kunjungan Lapas Kelas III Labuha</h1>
  <div class="sub">
    Periode {{ $dari->isoFormat('D MMMM Y') }} s.d. {{ $sampai->isoFormat('D MMMM Y') }}
    @if (!empty($filter['status'])) &middot; Status: {{ ucfirst($filter['status']) }} @endif
    @if (($filter['sumber'] ?? null) === 'akun') &middot; Sumber: Akun pengunjung @endif
    @if (($filter['sumber'] ?? null) === 'publik') &middot; Sumber: Pendaftaran publik @endif
    @if ($napiNama) &middot; Narapidana: {{ $napiNama }} @endif
    @if (!empty($filter['q'])) &middot; Pencarian: "{{ $filter['q'] }}" @endif
  </div>

  <table class="ringkasan">
    <tr>
      <td>Total: <strong>{{ $ringkasan['total'] }}</strong></td>
      <td>Pengunjung (NIK unik): <strong>{{ $ringkasan['pengunjung_unik'] }}</strong></td>
      <td>Menunggu: <strong>{{ $ringkasan['menunggu'] }}</strong></td>
      <td>Disetujui: <strong>{{ $ringkasan['disetujui'] }}</strong></td>
      <td>Selesai: <strong>{{ $ringkasan['selesai'] }}</strong></td>
      <td>Ditolak: <strong>{{ $ringkasan['ditolak'] }}</strong></td>
    </tr>
  </table>

  <h2>Rekap Harian</h2>
  <table>
    <thead>
      <tr>
        <th>Tanggal</th><th class="c">Total</th><th class="c">Menunggu</th>
        <th class="c">Disetujui</th><th class="c">Selesai</th><th class="c">Ditolak</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($harian as $h)
        <tr>
          <td>{{ \Carbon\Carbon::parse($h->tanggal)->isoFormat('dddd, D MMM Y') }}</td>
          <td class="c">{{ $h->total }}</td><td class="c">{{ $h->menunggu }}</td>
          <td class="c">{{ $h->disetujui }}</td><td class="c">{{ $h->selesai }}</td><td class="c">{{ $h->ditolak }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="c">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>

  <h2>Daftar Kunjungan</h2>
  <table>
    <thead>
      <tr>
        <th class="c" width="22">No</th>
        <th>Kode</th>
        <th>Tanggal / Jam</th>
        <th>Pengunjung</th>
        <th>NIK</th>
        <th>Hubungan</th>
        <th>Narapidana</th>
        <th class="c">Sumber</th>
        <th class="c">Status</th>
        <th>Masuk</th>
        <th>Keluar</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($data as $i => $k)
        <tr>
          <td class="c">{{ $i + 1 }}</td>
          <td>{{ $k->kode }}</td>
          <td>{{ $k->tanggal_kunjungan->format('d-m-Y') }}<br>{{ $k->jadwal?->jam_kunjungan }}</td>
          <td>{{ $k->nama }}<br>{{ $k->no_hp }}</td>
          <td>{{ $k->nik }}</td>
          <td>{{ $k->hubungan }}</td>
          <td>{{ $k->napidana->nama_lengkap ?? '-' }}</td>
          <td class="c">{{ $k->pengunjung_id ? 'Akun' : 'Publik' }}</td>
          <td class="c">{{ ucfirst($k->status) }}</td>
          <td>{{ $k->waktu_masuk?->format('H:i') ?? '-' }}</td>
          <td>{{ $k->waktu_keluar?->format('H:i') ?? '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="11" class="c">Tidak ada data.</td></tr>
      @endforelse
    </tbody>
  </table>

  @if ($ringkasan['total'] > $data->count())
    <p><em>Menampilkan {{ $data->count() }} dari {{ $ringkasan['total'] }} data. Unduh Excel untuk data lengkap.</em></p>
  @endif

  <table class="ttd">
    <tr>
      <td></td>
      <td>
        Labuha, {{ now()->isoFormat('D MMMM Y') }}<br>
        Dibuat oleh,<br><br><br><br>
        <strong>{{ $dicetakOleh }}</strong>
      </td>
    </tr>
  </table>
</body>
</html>