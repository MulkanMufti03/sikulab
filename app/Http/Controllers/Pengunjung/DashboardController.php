<?php

namespace App\Http\Controllers\Pengunjung;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $pengunjung = $request->user()->pengunjung()->with('napidana')->first();
        abort_unless($pengunjung, 403, 'Profil pengunjung belum lengkap. Hubungi petugas.');

        $total    = $pengunjung->kunjungan()->count();
        $selesai  = $pengunjung->kunjungan()->where('status', 'selesai')->count();
        $menunggu = $pengunjung->kunjungan()->where('status', 'menunggu')->count();

        $mendatang = $pengunjung->kunjungan()
            ->with(['jadwal', 'napidana'])
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->whereDate('tanggal_kunjungan', '>=', today())
            ->orderBy('tanggal_kunjungan')
            ->get();

        $riwayat = $pengunjung->kunjungan()
            ->with(['jadwal', 'napidana'])
            ->latest('tanggal_kunjungan')
            ->limit(5)
            ->get();

        return view('pengunjung.dashboard', compact('pengunjung', 'total', 'selesai', 'menunggu', 'mendatang', 'riwayat'));
    }
}