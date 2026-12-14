<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Napidana;
use App\Models\Pengunjung;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Petugas membuatkan akun untuk pengunjung lapas.
 * Setelah akun dibuat, pengunjung cukup login lalu memilih jadwal & narapidana
 * tanpa mengisi data diri / upload KTP lagi.
 */
class PetugasPengunjungController extends Controller
{
    public function index(Request $request)
    {
        $pengunjung = Pengunjung::with(['user', 'napidana'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('nik', 'like', "%{$s}%")
                ->orWhere('no_hp', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u
                    ->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%"))))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('petugas.pengunjung.index', compact('pengunjung'));
    }

    public function create()
    {
        $napi = Napidana::orderBy('nama_lengkap')->get();

        return view('petugas.pengunjung.create', ['napi' => $napi, 'pengunjung' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), [], $this->attributes());

        $password = $data['password'];   // diisi petugas; disimpan dalam bentuk hash
        $path = Storage::disk('local')->putFile('ktp-pengunjung', $request->file('foto_ktp'));

        try {
            $pengunjung = DB::transaction(function () use ($data, $password, $path) {
                $user = User::create([
                    'name'              => $data['name'],
                    'email'             => $data['email'],
                    'password'          => $password,          // di-hash otomatis oleh cast
                    'role'              => 'pengunjung',
                    'email_verified_at' => now(),
                ]);

                $p = Pengunjung::create([
                    'user_id'     => $user->id,
                    'nik'         => $data['nik'],
                    'no_hp'       => $data['no_hp'],
                    'alamat'      => $data['alamat'] ?? null,
                    'foto_ktp'    => $path,
                    'dibuat_oleh' => auth()->id(),
                ]);

                $this->syncNapi($p, $data['napi']);

                return $p;
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('petugas.pengunjung.show', $pengunjung->id)
            ->with('success', 'Akun pengunjung berhasil dibuat.')
            ->with('kredensial', ['email' => $data['email'], 'password' => $password]);
    }

    public function show($id)
    {
        $pengunjung = Pengunjung::with(['user', 'napidana', 'pembuat'])->findOrFail($id);

        $riwayat = $pengunjung->kunjungan()
            ->with(['jadwal', 'napidana'])
            ->latest('tanggal_kunjungan')
            ->limit(10)
            ->get();

        return view('petugas.pengunjung.show', compact('pengunjung', 'riwayat'));
    }

    public function edit($id)
    {
        $pengunjung = Pengunjung::with(['user', 'napidana'])->findOrFail($id);
        $napi = Napidana::orderBy('nama_lengkap')->get();

        return view('petugas.pengunjung.edit', compact('pengunjung', 'napi'));
    }

    public function update(Request $request, $id)
    {
        $pengunjung = Pengunjung::with('user')->findOrFail($id);
        $data = $request->validate($this->rules($pengunjung), [], $this->attributes());

        $pathBaru = $request->hasFile('foto_ktp')
            ? Storage::disk('local')->putFile('ktp-pengunjung', $request->file('foto_ktp'))
            : null;
        $pathLama = $pengunjung->foto_ktp;
        $passwordBaru = $data['password'] ?? null;   // kosong = password tidak diubah

        DB::transaction(function () use ($pengunjung, $data, $pathBaru, $passwordBaru) {
            $akun = ['name' => $data['name'], 'email' => $data['email']];
            if ($passwordBaru) {
                $akun['password'] = $passwordBaru;   // di-hash oleh cast
            }
            $pengunjung->user->update($akun);

            $pengunjung->update([
                'nik'      => $data['nik'],
                'no_hp'    => $data['no_hp'],
                'alamat'   => $data['alamat'] ?? null,
                'foto_ktp' => $pathBaru ?? $pengunjung->foto_ktp,
            ]);

            $this->syncNapi($pengunjung, $data['napi']);
        });

        if ($pathBaru) {
            Storage::disk('local')->delete($pathLama);
        }

        $redirect = redirect()->route('petugas.pengunjung.show', $pengunjung->id)
            ->with('success', 'Data pengunjung diperbarui.');

        if ($passwordBaru) {
            $redirect->with('kredensial', ['email' => $data['email'], 'password' => $passwordBaru]);
        }

        return $redirect;
    }

    /** Buat password baru (jika pengunjung lupa). Ditampilkan sekali saja. */
    public function resetPassword($id)
    {
        $pengunjung = Pengunjung::with('user')->findOrFail($id);
        $password = Str::password(10, symbols: false);

        $pengunjung->user->update(['password' => $password]);

        return redirect()->route('petugas.pengunjung.show', $pengunjung->id)
            ->with('success', 'Password berhasil direset.')
            ->with('kredensial', ['email' => $pengunjung->user->email, 'password' => $password]);
    }

    public function destroy($id)
    {
        $pengunjung = Pengunjung::with('user')->findOrFail($id);
        $nama = $pengunjung->user->name;
        $path = $pengunjung->foto_ktp;

        // Hapus user -> profil & pivot ikut terhapus (cascade).
        // Riwayat kunjungan tetap ada (pengunjung_id jadi NULL, KTP kunjungan adalah salinan sendiri).
        DB::transaction(fn () => $pengunjung->user->delete());
        Storage::disk('local')->delete($path);

        return redirect()->route('petugas.pengunjung.index')
            ->with('success', "Akun pengunjung {$nama} dihapus.");
    }

    /** Foto KTP dari profil pengunjung (private). */
    public function ktp($id)
    {
        $pengunjung = Pengunjung::findOrFail($id);

        abort_unless(Storage::disk('local')->exists($pengunjung->foto_ktp), 404);

        return Storage::disk('local')->response($pengunjung->foto_ktp);
    }

    // ---------------------------------------------------------------

    private function rules(?Pengunjung $p = null): array
    {
        return [
            'name'            => ['required', 'string', 'max:100'],
            'email'           => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($p?->user_id)],
            'password'        => [$p ? 'nullable' : 'required', 'string', Password::min(8)],
            'nik'             => ['required', 'digits:16', Rule::unique('pengunjung', 'nik')->ignore($p?->id)],
            'no_hp'           => ['required', 'regex:/^[0-9+]{9,15}$/'],
            'alamat'          => ['nullable', 'string', 'max:500'],
            'foto_ktp'        => [$p ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'napi'            => ['required', 'array', 'min:1'],
            'napi.*.id'       => ['required', 'distinct', Rule::exists((new Napidana)->getTable(), 'id')],
            'napi.*.hubungan' => ['required', 'string', 'max:50'],
        ];
    }

    private function attributes(): array
    {
        return [
            'name'            => 'nama lengkap',
            'nik'             => 'NIK',
            'password'        => 'password',
            'no_hp'           => 'no. HP',
            'foto_ktp'        => 'foto KTP',
            'napi'            => 'narapidana',
            'napi.*.id'       => 'narapidana',
            'napi.*.hubungan' => 'hubungan',
        ];
    }

    private function syncNapi(Pengunjung $p, array $napi): void
    {
        $p->napidana()->sync(
            collect($napi)->mapWithKeys(fn ($r) => [(int) $r['id'] => ['hubungan' => $r['hubungan']]])->all()
        );
    }
}