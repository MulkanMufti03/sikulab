<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKunjungan;
use App\Models\Kunjungan;
use App\Models\Napidana;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    /** Panjang grafik tren (hari terakhir, termasuk hari ini). */
    private const HARI_TREN = 14;

    public function index()
    {
        $hariIni        = today();
        $awalBulan      = now()->startOfMonth();
        $akhirBulan     = now()->endOfMonth();
        $awalBulanLalu  = now()->subMonthNoOverflow()->startOfMonth();
        $akhirBulanLalu = now()->subMonthNoOverflow()->endOfMonth();

        // ---------- Kartu statistik ----------
        $kunjunganHariIni = Kunjungan::whereDate('tanggal_kunjungan', $hariIni)->count();
        $menunggu         = Kunjungan::where('status', 'menunggu')->count();
        $bulanIni         = $this->antara($awalBulan, $akhirBulan)->count();
        $bulanLalu        = $this->antara($awalBulanLalu, $akhirBulanLalu)->count();

        // Perubahan dibanding bulan lalu (null jika bulan lalu kosong)
        $perubahan = $bulanLalu > 0 ? (int) round(($bulanIni - $bulanLalu) / $bulanLalu * 100) : null;

        $napiTotal = Napidana::count();
        $napiAktif = Napidana::where('status', 'Aktif')->count();

        $stat = [
            'hari_ini'       => $kunjunganHariIni,
            'menunggu'       => $menunggu,
            'bulan_ini'      => $bulanIni,
            'perubahan'      => $perubahan,
            'napi_total'     => $napiTotal,
            'napi_aktif'     => $napiAktif,
            'akun_pengunjung' => User::where('role', 'pengunjung')->count(),
            'akun_petugas'   => User::where('role', 'petugas')->count(),
            'jadwal_aktif'   => JadwalKunjungan::where('status', 'aktif')->count(),
        ];

        // ---------- Tren N hari terakhir ----------
        $mulai = today()->subDays(self::HARI_TREN - 1);

        $perTanggal = Kunjungan::whereDate('tanggal_kunjungan', '>=', $mulai)
            ->whereDate('tanggal_kunjungan', '<=', $hariIni)
            ->selectRaw('tanggal_kunjungan as tgl, COUNT(*) as total')
            ->groupBy('tanggal_kunjungan')
            ->get()
            ->mapWithKeys(fn ($r) => [Carbon::parse($r->tgl)->toDateString() => (int) $r->total]);

        $trenLabel = [];
        $trenData  = [];
        for ($i = 0; $i < self::HARI_TREN; $i++) {
            $tgl         = $mulai->copy()->addDays($i);
            $trenLabel[] = $tgl->isoFormat('D MMM');
            $trenData[]  = $perTanggal[$tgl->toDateString()] ?? 0;
        }

        // ---------- Status & sumber bulan ini ----------
        $perStatus = $this->antara($awalBulan, $akhirBulan)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusData = [
            (int) ($perStatus['menunggu'] ?? 0),
            (int) ($perStatus['disetujui'] ?? 0),
            (int) ($perStatus['selesai'] ?? 0),
            (int) ($perStatus['ditolak'] ?? 0),
        ];

        $dariAkun    = $this->antara($awalBulan, $akhirBulan)->whereNotNull('pengunjung_id')->count();
        $persenAkun  = $bulanIni > 0 ? (int) round($dariAkun / $bulanIni * 100) : 0;

        // ---------- Jadwal hari ini + pemakaian kuota ----------
        $namaHari = now()->locale('id')->isoFormat('dddd');   // Senin, Selasa, ...

        $terpakai = Kunjungan::whereDate('tanggal_kunjungan', $hariIni)
            ->whereIn('status', Kunjungan::STATUS_PAKAI_KUOTA)
            ->selectRaw('jadwal_id, COUNT(*) as total')
            ->groupBy('jadwal_id')
            ->pluck('total', 'jadwal_id');

        $jadwalHariIni = JadwalKunjungan::where('status', 'aktif')
            ->where('hari', $namaHari)
            ->get()
            ->sortBy('jam_mulai')
            ->values()
            ->map(function ($j) use ($terpakai) {
                $j->terpakai = (int) ($terpakai[$j->id] ?? 0);
                $j->persen   = $j->kuota > 0 ? min(100, (int) round($j->terpakai / $j->kuota * 100)) : 0;

                return $j;
            });

        // ---------- Kunjungan terbaru ----------
        $terbaru = Kunjungan::with(['napidana', 'jadwal'])->latest()->limit(6)->get();

        // ---------- Narapidana paling sering dikunjungi bulan ini ----------
        $topNapi = $this->antara($awalBulan, $akhirBulan)
            ->where('status', '!=', 'ditolak')
            ->with('napidana')
            ->selectRaw('napidana_id, COUNT(*) as total')
            ->groupBy('napidana_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // ---------- Komposisi narapidana per status ----------
        $napiPerStatus = Napidana::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', compact(
            'stat', 'trenLabel', 'trenData', 'statusData', 'dariAkun', 'persenAkun',
            'namaHari', 'jadwalHariIni', 'terbaru', 'topNapi', 'napiPerStatus'
        ));
    }

    /** Kunjungan pada rentang tanggal (inklusif). */
    private function antara(Carbon $dari, Carbon $sampai): Builder
    {
        return Kunjungan::query()
            ->whereDate('tanggal_kunjungan', '>=', $dari->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $sampai->toDateString());
    }
}