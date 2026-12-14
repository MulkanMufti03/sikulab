<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAKS_PERCOBAAN = 5;     // percobaan gagal per email + IP
    private const DETIK_BLOKIR   = 60;

    // Tampilkan form login
    public function showLoginForm()
    {
        return view('auth.login'); // sesuaikan path view kamu
    }

    // Proses login (admin, petugas, dan pengunjung memakai form yang sama)
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $kunci = Str::lower($request->email) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $detik = RateLimiter::availableIn($kunci);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.",
            ])->onlyInput('email');
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($kunci, self::DETIK_BLOKIR);

            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($kunci);

        /** @var User $user */
        $user = Auth::user();

        // Role tidak dikenal (mis. data lama / salah isi)
        if (! in_array($user->role, ['admin', 'petugas', 'pengunjung'], true)) {
            return $this->tolakLogin($request, 'Akun Anda belum memiliki hak akses. Hubungi petugas.');
        }

        // Akun pengunjung harus punya profil (NIK, KTP, narapidana) yang dibuat petugas
        if ($user->isPengunjung() && ! $user->pengunjung()->exists()) {
            return $this->tolakLogin($request, 'Profil pengunjung belum lengkap. Hubungi petugas lapas.');
        }

        $request->session()->regenerate(); // wajib untuk cegah session fixation

        // 'intended' = halaman yang tadi dituju sebelum diminta login.
        // Jika halaman itu bukan milik role-nya, middleware CheckRole mengalihkan ke dashboard yang benar.
        return redirect()->intended($this->halamanUtama($user));
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken(); // wajib setelah logout

        return redirect()->route('halamanutama');
    }

    // ---------------------------------------------------------------

    /** Dashboard sesuai role. */
    private function halamanUtama(User $user): string
    {
        return route(match ($user->role) {
            'admin'      => 'admin.dashboard',
            'pengunjung' => 'pengunjung.dashboard',
            'petugas'      => 'petugas.dashboard',
        });
    }

    /** Batalkan login yang sudah terlanjur berhasil, lalu kembali ke form dengan pesan. */
    private function tolakLogin(Request $request, string $pesan)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.login')
            ->withErrors(['email' => $pesan])
            ->withInput($request->only('email'));
    }
}