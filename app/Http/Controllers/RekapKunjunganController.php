<?php

namespace App\Http\Controllers;

use App\Exports\RekapKunjunganExport;
use App\Models\Kunjungan;
use App\Models\Napidana;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Rekap kunjungan untuk admin & petugas (route: role:admin,petugas).
 * Fitur: filter periode/status/narapidana/sumber, ringkasan, rekap harian,
 *        daftar detail, serta unduh Excel (.xlsx) dan PDF.
 */
class RekapKunjunganController extends Controller
{
    private const STATUS = ['menunggu', 'disetujui', 'ditolak', 'selesai'];

    /** Batas baris di PDF supaya tidak kehabisan memori. Data lengkap ada di Excel. */
    private const MAKS_BARIS_PDF = 3000;

    /**
     * Layout per role. Sesuaikan jika nama view sidebar admin kamu berbeda
     * (file sidebar admin tidak saya terima, jadi 'admin.sidebar' adalah tebakan).
     */
    private const LAYOUT = [
        'admin'   => 'admin.sidebar',
        'petugas' => 'petugas.sidebar',
    ];

    public function index(Request $request)
    {
        $request->validate($this->aturan($request));
        [$dari, $sampai] = $this->periode($request);

        $dasar = $this->query($request, $dari, $sampai);

        $kunjungan = (clone $dasar)
            ->with(['jadwal', 'napidana'])
            ->orderByDesc('tanggal_kunjungan')
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('rekap.index', [
            'layout'     => $this->layout(),
            'dari'       => $dari,
            'sampai'     => $sampai,
            'ringkasan'  => $this->ringkasan($dasar),
            'harian'     => $this->harian($dasar),
            'kunjungan'  => $kunjungan,
            'napi'       => Napidana::orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'no_registrasi']),
            'statusList' => self::STATUS,
        ]);
    }

    /** Unduh Excel (.xlsx): sheet "Kunjungan" + sheet "Ringkasan". Mengikuti filter yang aktif. */
    public function excel(Request $request)
    {
        $request->validate($this->aturan($request));
        [$dari, $sampai] = $this->periode($request);

        $dasar = $this->query($request, $dari, $sampai);

        $detail = (clone $dasar)
            ->with(['jadwal', 'napidana'])
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id');

        return Excel::download(
            new RekapKunjunganExport($detail, $this->ringkasan($dasar), $this->harian($dasar), $dari, $sampai),
            $this->namaFile($dari, $sampai, 'xlsx')
        );
    }

    /** Unduh PDF (A4 landscape). Mengikuti filter yang aktif. */
    public function pdf(Request $request)
    {
        $request->validate($this->aturan($request));
        [$dari, $sampai] = $this->periode($request);

        $dasar = $this->query($request, $dari, $sampai);

        $data = (clone $dasar)
            ->with(['jadwal', 'napidana'])
            ->orderBy('tanggal_kunjungan')
            ->orderBy('id')
            ->limit(self::MAKS_BARIS_PDF)
            ->get();

        $pdf = Pdf::loadView('rekap.pdf', [
            'dari'      => $dari,
            'sampai'    => $sampai,
            'ringkasan' => $this->ringkasan($dasar),
            'harian'    => $this->harian($dasar),
            'data'      => $data,
            'filter'    => $request->only(['status', 'sumber', 'q']),
            'napiNama'  => $request->napidana_id ? Napidana::find($request->napidana_id)?->nama_lengkap : null,
            'dicetakOleh' => auth()->user()->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($this->namaFile($dari, $sampai, 'pdf'));
    }

    // ---------------------------------------------------------------

    private function query(Request $r, Carbon $dari, Carbon $sampai): Builder
    {
        return Kunjungan::query()
            ->whereDate('tanggal_kunjungan', '>=', $dari->toDateString())
            ->whereDate('tanggal_kunjungan', '<=', $sampai->toDateString())
            ->when(in_array($r->status, self::STATUS, true), fn ($q) => $q->where('status', $r->status))
            ->when($r->napidana_id, fn ($q, $id) => $q->where('napidana_id', $id))
            ->when($r->sumber === 'akun', fn ($q) => $q->whereNotNull('pengunjung_id'))
            ->when($r->sumber === 'publik', fn ($q) => $q->whereNull('pengunjung_id'))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('nama', 'like', "%{$s}%")
                ->orWhere('kode', 'like', "%{$s}%")
                ->orWhere('nik', 'like', "%{$s}%")
                ->orWhere('no_hp', 'like', "%{$s}%")));
    }

    private function ringkasan(Builder $dasar): array
    {
        $perStatus = (clone $dasar)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'total'           => (int) $perStatus->sum(),
            'menunggu'        => (int) ($perStatus['menunggu'] ?? 0),
            'disetujui'       => (int) ($perStatus['disetujui'] ?? 0),
            'selesai'         => (int) ($perStatus['selesai'] ?? 0),
            'ditolak'         => (int) ($perStatus['ditolak'] ?? 0),
            'pengunjung_unik' => (clone $dasar)->distinct()->count('nik'),
            'dari_akun'       => (clone $dasar)->whereNotNull('pengunjung_id')->count(),
        ];
    }

    /** Rekap per tanggal. */
    private function harian(Builder $dasar): Collection
    {
        return (clone $dasar)
            ->selectRaw("tanggal_kunjungan as tanggal,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'menunggu'  THEN 1 ELSE 0 END) as menunggu,
                SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                SUM(CASE WHEN status = 'selesai'   THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN status = 'ditolak'   THEN 1 ELSE 0 END) as ditolak")
            ->groupBy('tanggal_kunjungan')
            ->orderBy('tanggal_kunjungan')
            ->get();
    }

    /** Default periode = bulan berjalan. */
    private function periode(Request $r): array
    {
        $dari   = $r->filled('dari') ? Carbon::parse($r->dari)->startOfDay() : now()->startOfMonth();
        $sampai = $r->filled('sampai') ? Carbon::parse($r->sampai)->endOfDay() : $dari->copy()->endOfMonth();

        return [$dari, $sampai];
    }

    private function namaFile(Carbon $dari, Carbon $sampai, string $ekstensi): string
    {
        return 'rekap-kunjungan_' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.' . $ekstensi;
    }

    private function aturan(Request $r): array
    {
        return [
            'dari'        => ['nullable', 'date'],
            'sampai'      => array_filter(['nullable', 'date', $r->filled('dari') ? 'after_or_equal:dari' : null]),
            'status'      => ['nullable', 'in:' . implode(',', self::STATUS)],
            'sumber'      => ['nullable', 'in:akun,publik'],
            'napidana_id' => ['nullable', 'integer'],
            'q'           => ['nullable', 'string', 'max:100'],
        ];
    }

    private function layout(): string
    {
        return self::LAYOUT[auth()->user()->role] ?? 'petugas.sidebar';
    }
}