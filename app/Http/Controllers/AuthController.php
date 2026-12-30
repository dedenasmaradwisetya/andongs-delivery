<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/**
 * Login & logout untuk semua role (admin, driver, konsumen),
 * serta pendaftaran akun driver dan konsumen.
 */
class AuthController extends Controller
{
    /** Jenis akun untuk halaman masuk: pelanggan, driver, admin. */
    public const PERAN_MASUK = [
        'konsumen' => ['label' => 'Pelanggan', 'ikon' => '🙋'],
        'driver' => ['label' => 'Mitra Driver', 'ikon' => '🛵'],
        'resto' => ['label' => 'Mitra Usaha', 'ikon' => '🏪'],
        'admin' => ['label' => 'Admin', 'ikon' => '🛠️'],
    ];

    public function formLogin(Request $request)
    {
        $peran = array_key_exists($request->query('peran'), self::PERAN_MASUK) ? $request->query('peran') : 'konsumen';

        return view('auth.login', ['peran' => $peran, 'daftarPeran' => self::PERAN_MASUK]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'peran' => ['required', 'in:'.implode(',', array_keys(self::PERAN_MASUK))],
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']], $request->boolean('ingat'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        // Akun yang dinonaktifkan admin tidak bisa masuk
        if (! $request->user()->isAktif()) {
            $alasan = $request->user()->alasan_nonaktif;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Punten, akun ini sedang dinonaktifkan admin'.($alasan ? ' ('.$alasan.')' : '').'. Hubungi admin Andong’s Delivery.'])
                ->onlyInput('email');
        }

        // Driver yang dokumennya belum disetujui atau ditolak admin tidak boleh masuk ke aplikasi driver
        $profil = $request->user()->isDriver() ? $request->user()->driver : null;
        if ($profil && ($profil->menungguVerifikasi() || $profil->ditolak())) {
            $user = $request->user();
            $ditolak = $profil->ditolak();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $request->session()->put('menunggu_driver_id', $user->id);

            return redirect()->route($ditolak ? 'daftar.driver.ditolak' : 'daftar.driver.menunggu');
        }

        // Pemilik resto yang restorannya belum disetujui atau ditolak: ke halaman status, belum boleh masuk
        if ($request->user()->isResto() && ! $request->user()->restoran) {
            $user = $request->user();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('menunggu_resto_id', $user->id);

            return redirect()->route('daftar.resto.status');
        }

        // Login dipisah: akun driver masuk lewat "Masuk Driver", pelanggan lewat "Masuk Pelanggan", dst.
        $role = $request->user()->role;
        if ($role !== $data['peran']) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $benar = self::PERAN_MASUK[$role] ?? ['label' => $role, 'ikon' => ''];

            return redirect()->route('login', ['peran' => $role])
                ->withErrors(['email' => 'Punten, akun ini terdaftar sebagai '.$benar['label'].'. Silakan masuk di sini.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return redirect()->intended($request->user()->halamanUtama());
    }

    public function logout(Request $request)
    {
        // Driver otomatis offline saat logout
        $request->user()->driver?->update(['status' => 'offline']);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Kamu sudah keluar.');
    }

    public function formDaftarDriver()
    {
        return view('auth.daftar-driver');
    }

    public function daftarDriver(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/', 'unique:users,no_hp'],
            'plat_nomor' => ['required', 'string', 'max:15'],
            'merk_motor' => ['required', 'string', 'max:50'],
            'password' => ['required', 'confirmed', Password::min(8)],
            // Dokumen untuk verifikasi admin
            'foto_sim' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_stnk' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_ktp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-14 angka.',
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar. Satu nomor hanya untuk satu akun.',
        ], Driver::DOKUMEN);

        // Simpan ke tabel users dan drivers sekaligus
        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp'],
                'role' => 'driver',
                'password' => $data['password'],
            ]);

            $user->driver()->create([
                'plat_nomor' => strtoupper($data['plat_nomor']),
                'merk_motor' => $data['merk_motor'],
                'jenis_motor' => Driver::tebakJenis($data['merk_motor']), // ikon peta ikut merk motor
                'status_verifikasi' => 'menunggu', // harus disetujui admin dulu
                // Dokumen disimpan privat: hanya pemilik & admin yang bisa membuka
                'foto_sim' => $request->file('foto_sim')->store('foto/dokumen/'.$user->id, 'local'),
                'foto_stnk' => $request->file('foto_stnk')->store('foto/dokumen/'.$user->id, 'local'),
                'foto_ktp' => $request->file('foto_ktp')->store('foto/dokumen/'.$user->id, 'local'),
            ]);

            return $user;
        });

        // Tidak langsung masuk: tampilkan halaman "menunggu verifikasi admin"
        $request->session()->regenerate();
        $request->session()->put('menunggu_driver_id', $user->id);

        return redirect()->route('daftar.driver.menunggu');
    }

    /** Halaman status pendaftaran driver: menunggu atau disetujui (tanpa login). Kalau ditolak, ke halaman penolakan. */
    public function menungguDriver(Request $request)
    {
        $user = $this->driverPendaftar($request);
        if (! $user) {
            return redirect()->route('login', ['peran' => 'driver']);
        }
        if ($user->driver->ditolak()) {
            return redirect()->route('daftar.driver.ditolak');
        }

        return view('auth.menunggu-verifikasi', ['user' => $user, 'profil' => $user->driver]);
    }

    /** Halaman pendaftaran driver ditolak admin, lengkap dengan alasannya (tanpa login). */
    public function ditolakDriver(Request $request)
    {
        $user = $this->driverPendaftar($request);
        if (! $user) {
            return redirect()->route('login', ['peran' => 'driver']);
        }
        if (! $user->driver->ditolak()) {
            return redirect()->route('daftar.driver.menunggu');
        }

        return view('auth.pendaftaran-ditolak', ['user' => $user, 'profil' => $user->driver]);
    }

    /**
     * Daftar ulang setelah ditolak: data pendaftaran yang ditolak (akun, dokumen) dihapus
     * supaya email dan nomor HP yang sama bisa dipakai mendaftar lagi.
     */
    public function daftarUlangDriver(Request $request)
    {
        $user = $this->driverPendaftar($request);
        if (! $user || ! $user->driver->ditolak()) {
            return redirect()->route('login', ['peran' => 'driver']);
        }

        $id = $user->id;
        $foto = $user->foto;
        DB::transaction(fn () => $user->delete());
        \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory('foto/dokumen/'.$id);
        if ($foto) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($foto);
        }
        $request->session()->forget('menunggu_driver_id');

        return redirect()->route('daftar.driver')
            ->with('sukses', 'Data pendaftaran sebelumnya sudah dihapus. Silakan daftar ulang dengan dokumen yang benar.');
    }

    /** Akun driver yang barusan mendaftar / mencoba masuk di browser ini (dari sesi), atau null. */
    private function driverPendaftar(Request $request): ?User
    {
        $user = User::with('driver')->find($request->session()->get('menunggu_driver_id'));

        return $user && $user->isDriver() && $user->driver ? $user : null;
    }

    public function formDaftarKonsumen()
    {
        return view('auth.daftar-konsumen');
    }

    public function daftarKonsumen(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/', 'unique:users,no_hp'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-14 angka.',
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar. Satu nomor hanya untuk satu akun.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'role' => 'konsumen',
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('konsumen.dashboard')
            ->with('sukses', 'Akun berhasil dibuat. Selamat datang, '.$user->name.'!');
    }
}
