<?php

namespace App\Http\Controllers;

use App\Models\Kunjungan;
use Illuminate\Support\Facades\Storage;

/**
 * Menampilkan foto KTP dari disk private.
 * - admin & petugas : boleh melihat semua
 * - pengunjung      : hanya KTP dari kunjungan miliknya sendiri
 */
class KtpController extends Controller
{
    public function __invoke($id)
    {
        $kunjungan = Kunjungan::findOrFail($id);
        $user = auth()->user();

        if ($user->isPengunjung()) {
            abort_unless(
                $kunjungan->pengunjung_id && $kunjungan->pengunjung_id === $user->pengunjung?->id,
                403
            );
        }

        abort_unless(Storage::disk('local')->exists($kunjungan->foto_ktp), 404);

        return Storage::disk('local')->response($kunjungan->foto_ktp);
    }
}