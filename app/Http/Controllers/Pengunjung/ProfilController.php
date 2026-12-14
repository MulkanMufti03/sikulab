<?php

namespace App\Http\Controllers\Pengunjung;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $pengunjung = $user->pengunjung()->with('napidana')->first();
        abort_unless($pengunjung, 403, 'Profil pengunjung belum lengkap. Hubungi petugas.');

        return view('pengunjung.profil.edit', compact('user', 'pengunjung'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password'      => ['required', 'confirmed', Password::min(8)],
        ], [
            'password_lama.required'         => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama tidak sesuai.',
            'password.confirmed'             => 'Konfirmasi password baru tidak cocok.',
        ]);

        $request->user()->update(['password' => $request->password]);   // di-hash oleh cast

        return back()->with('success', 'Password berhasil diganti.');
    }
}