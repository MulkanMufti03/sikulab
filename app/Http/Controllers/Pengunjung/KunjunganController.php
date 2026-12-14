<?php

namespace App\Http\Controllers\Pengunjung;

use App\Http\Controllers\Controller;
use App\Models\JadwalKunjungan;
use App\Models\Kunjungan;
use App\Models\Pengunjung;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengunjung yang sudah punya akun membuat kunjungan tanpa isi data diri / upload KTP lagi.
 *
 * ASUMSI tentang tabel jadwal_kunjungan (file model & controller jadwal tidak saya terima).
 * Jika nama kolom di project kamu beda, cukup ubah method slotTersedia() di bawah:
 *   - status  : 'aktif' = jadwal dipakai
 *   - hari    : nama hari bahasa Indonesia ('Senin', 'Selasa', ... 'Minggu')
 *   - kuota   : jumlah maksimal pengunjung per jadwal per tanggal
 *   - jam_kunjungan, keterangan : dibaca dari model (jam_kunjungan = accessor, bukan kolom)
 */
class KunjunganController extends Controller
{
    /** Berapa hari ke depan (termasuk hari ini) yang bisa dipilih. */
    private const RENTANG_HARI = 3;

    /**
     * Status awal kunjungan dari akun pengunjung.
     * 'disetujui' karena identitas sudah diverifikasi petugas saat akun dibuat.
     * Ganti ke 'menunggu' jika petugas tetap ingin menyetujui satu per satu.
     */
    private const STATUS_AWAL = 'disetujui';

    public function index(Request $request)
    {
        $pengunjung = $this->profil($request);
        $status = $request->status;

        $kunjungan = $pengunjung->kunjungan()
            ->with(['jadwal', 'napidana'])
            ->when(in_array($status, ['menunggu', 'disetujui', 'ditolak', 'selesai'], true),
                fn ($q) => $q->where('status', $status))
            ->latest('tanggal_kunjungan')
            ->paginate(10)
            ->withQueryString();

        return view('pengunjung.kunjungan.index', compact('kunjungan', 'status'));
    }

    public function create(Request $request)
    {
        $pengunjung = $this->profil($request)->load('napidana');
        $slots = $this->slotTersedia();

        return view('pengunjung.kunjungan.create', compact('pengunjung', 'slots'));
    }

    public function store(Request $request)
    {
        $pengunjung = $this->profil($request)->load('napidana');

        $data = $request->validate([
            'slot'        => ['required', 'string'],
            'napidana_id' => ['required', 'integer'],
        ], [
            'slot.required'        => 'Pilih jadwal kunjungan.',
            'napidana_id.required' => 'Pilih narapidana yang dikunjungi.',
        ]);

        // Slot dicocokkan dengan daftar yang tersedia (mencegah tanggal/jadwal palsu dari form)
        $slot = $this->slotTersedia()->firstWhere('key', $data['slot']);
        if (! $slot) {
            return back()->withInput()->withErrors(['slot' => 'Jadwal tidak tersedia.']);
        }

        // Narapidana harus yang terdaftar pada akun ini
        $napi = $pengunjung->napidana->firstWhere('id', (int) $data['napidana_id']);
        if (! $napi) {
            return back()->withInput()->withErrors(['napidana_id' => 'Narapidana tidak terdaftar pada akun Anda.']);
        }

        $tanggal = $slot->tanggal->toDateString();

        $hasil = DB::transaction(function () use ($pengunjung, $slot, $napi, $tanggal) {
            // Kunci baris jadwal agar dua orang tidak merebut kuota terakhir bersamaan
            JadwalKunjungan::whereKey($slot->jadwal->id)->lockForUpdate()->first();

            $terpakai = Kunjungan::where('jadwal_id', $slot->jadwal->id)
                ->whereDate('tanggal_kunjungan', $tanggal)
                ->whereIn('status', Kunjungan::STATUS_PAKAI_KUOTA)
                ->count();

            if ($terpakai >= $slot->jadwal->kuota) {
                return 'penuh';
            }

            $sudahAda = Kunjungan::where('pengunjung_id', $pengunjung->id)
                ->whereDate('tanggal_kunjungan', $tanggal)
                ->whereIn('status', Kunjungan::STATUS_PAKAI_KUOTA)
                ->exists();

            if ($sudahAda) {
                return 'duplikat';
            }

            return Kunjungan::create([
                'kode'              => Kunjungan::generateKode(),
                'jadwal_id'         => $slot->jadwal->id,
                'pengunjung_id'     => $pengunjung->id,
                'tanggal_kunjungan' => $tanggal,
                'napidana_id'       => $napi->id,
                'nama'              => $pengunjung->user->name,
                'nik'               => $pengunjung->nik,
                'no_hp'             => $pengunjung->no_hp,
                'hubungan'          => $napi->pivot->hubungan,
                'alamat'            => $pengunjung->alamat,
                'foto_ktp'          => $this->salinKtp($pengunjung),
                'status'            => self::STATUS_AWAL,
            ]);
        });

        if ($hasil === 'penuh') {
            return back()->withInput()->withErrors(['slot' => 'Kuota jadwal ini baru saja penuh. Pilih jadwal lain.']);
        }
        if ($hasil === 'duplikat') {
            return back()->withInput()->withErrors(['slot' => 'Anda sudah punya kunjungan aktif pada tanggal tersebut.']);
        }

        return redirect()->route('pengunjung.kunjungan.show', $hasil->id)
            ->with('success', 'Kunjungan berhasil didaftarkan. Tunjukkan kode ' . $hasil->kode . ' kepada petugas.');
    }

    public function show(Request $request, $id)
    {
        $kunjungan = $this->profil($request)->kunjungan()
            ->with(['jadwal', 'napidana'])
            ->findOrFail($id);   // hanya kunjungan milik sendiri

        return view('pengunjung.kunjungan.show', compact('kunjungan'));
    }

    // ---------------------------------------------------------------

    private function profil(Request $request): Pengunjung
    {
        $p = $request->user()->pengunjung;
        abort_unless($p, 403, 'Profil pengunjung belum lengkap. Hubungi petugas.');

        return $p;
    }

    /** Foto KTP kunjungan = salinan sendiri, supaya riwayat tetap utuh walau akun dihapus. */
    private function salinKtp(Pengunjung $p): string
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($p->foto_ktp)) {
            return $p->foto_ktp;
        }

        $baru = 'ktp/' . Str::uuid() . '.' . pathinfo($p->foto_ktp, PATHINFO_EXTENSION);
        $disk->copy($p->foto_ktp, $baru);

        return $baru;
    }

    /** Daftar slot (jadwal x tanggal) untuk RENTANG_HARI ke depan beserta sisa kuota. */
    private function slotTersedia(): Collection
    {
        $slots = collect();

        for ($i = 0; $i < self::RENTANG_HARI; $i++) {
            $tanggal = today()->addDays($i);
            $hari = $tanggal->copy()->locale('id')->isoFormat('dddd');   // Senin, Selasa, ...

            // jam_kunjungan di sini accessor/atribut model (bukan kolom tabel),
            // jadi diurutkan setelah data diambil, bukan lewat orderBy SQL.
            $jadwal = JadwalKunjungan::where('status', 'aktif')
                ->where('hari', $hari)
                ->get()
                ->sortBy('jam_kunjungan')
                ->values();

            foreach ($jadwal as $j) {
                $terpakai = Kunjungan::where('jadwal_id', $j->id)
                    ->whereDate('tanggal_kunjungan', $tanggal)
                    ->whereIn('status', Kunjungan::STATUS_PAKAI_KUOTA)
                    ->count();

                $slots->push((object) [
                    'key'     => $j->id . '|' . $tanggal->toDateString(),
                    'jadwal'  => $j,
                    'tanggal' => $tanggal,
                    'sisa'    => max(0, $j->kuota - $terpakai),
                ]);
            }
        }

        return $slots;
    }
}