<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as AturanSandi;

/**
 * Lupa kata sandi: kirim tautan atur ulang ke email, lalu buat kata sandi baru.
 * Di mode demo (tanpa server email), tautannya juga ditampilkan di layar.
 */
class LupaSandiController extends Controller
{
    public function form()
    {
        return view('auth.lupa-sandi');
    }

    public function kirim(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        // Tautan hanya ditampilkan di layar kalau belum ada server email sungguhan (MAIL_MAILER=log) dan mode demo aktif
        $tampilkanTautan = config('hayu.mode_demo') && in_array(config('mail.default'), ['log', 'array'], true);

        $tautanDemo = null;
        try {
            $status = Password::sendResetLink(['email' => $data['email']], function (User $user, string $token) use (&$tautanDemo, $tampilkanTautan) {
                $user->sendPasswordResetNotification($token);
                if ($tampilkanTautan) {
                    $tautanDemo = route('password.reset', ['token' => $token, 'email' => $user->email]);
                }
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => 'Email gagal dikirim. Coba lagi sebentar, atau hubungi admin lewat WhatsApp.'])->onlyInput('email');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Permintaan terlalu sering. Tunggu sebentar, lalu coba lagi.'])->onlyInput('email');
        }

        // Pesan sama untuk email terdaftar maupun tidak, supaya daftar akun tidak bisa ditebak
        return back()
            ->with('sukses', 'Kalau email itu terdaftar, tautan untuk membuat kata sandi baru sudah kami kirim. Cek kotak masuk atau folder spam.')
            ->with('tautan_demo', $tautanDemo);
    }

    public function formReset(Request $request, string $token)
    {
        return view('auth.reset-sandi', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', AturanSandi::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withErrors(['email' => 'Tautan sudah tidak berlaku atau email tidak cocok. Minta tautan baru dari halaman Lupa kata sandi.'])
                ->onlyInput('email');
        }

        $peran = User::where('email', $data['email'])->value('role') ?? 'konsumen';

        return redirect()->route('login', ['peran' => $peran])
            ->with('sukses', 'Kata sandi baru tersimpan. Silakan masuk.');
    }

    // ---------- Lewat nomor HP (kode verifikasi 6 angka) ----------

    /** Ubah nomor ke bentuk 62xxxxxxxx supaya 0812..., +62812..., dan 62812... dianggap sama. */
    private function normalHp(string $hp): string
    {
        $angka = preg_replace('/\D+/', '', $hp);
        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        return str_starts_with($angka, '62') ? $angka : '62'.$angka;
    }

    private function cariAkunDariHp(string $hpNormal): ?User
    {
        $tanpaKode = substr($hpNormal, 2);
        $variasi = [$hpNormal, '+'.$hpNormal, '0'.$tanpaKode, $tanpaKode];

        return User::whereIn('no_hp', $variasi)->where('aktif', true)->first();
    }

    public function kirimHp(Request $request)
    {
        $data = $request->validate(['no_hp' => ['required', 'string', 'min:9', 'max:20']], [
            'no_hp.required' => 'Nomor HP wajib diisi.',
        ]);
        $hp = $this->normalHp($data['no_hp']);

        // Kode hanya dibuat kalau nomor terdaftar, tapi pesannya sama supaya nomor tidak bisa ditebak
        $kodeDemo = null;
        if ($this->cariAkunDariHp($hp)) {
            $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Cache::put('otp_hp:'.$hp, ['hash' => Hash::make($kode), 'salah' => 0], now()->addMinutes(5));

            if (config('hayu.mode_demo')) {
                // Belum ada pengirim SMS/WhatsApp sungguhan: kode ditampilkan di layar (mode demo)
                $kodeDemo = $kode;
            } else {
                report(new \RuntimeException('Pengirim SMS belum dipasang; kode verifikasi HP tidak terkirim.'));
            }
        }

        return redirect()->route('password.hp.kode', ['hp' => $hp])
            ->with('sukses', 'Kalau nomor itu terdaftar, kode verifikasi 6 angka berlaku 5 menit.')
            ->with('kode_demo', $kodeDemo);
    }

    public function formKode(Request $request)
    {
        return view('auth.kode-sandi', ['hp' => $this->normalHp((string) $request->query('hp', ''))]);
    }

    public function simpanKode(Request $request)
    {
        $data = $request->validate([
            'hp' => ['required', 'string'],
            'kode' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', AturanSandi::min(8)],
        ], ['kode.digits' => 'Kode harus 6 angka.']);

        $hp = $this->normalHp($data['hp']);
        $kunci = 'otp_hp:'.$hp;
        $simpanan = Cache::get($kunci);
        $akun = $this->cariAkunDariHp($hp);
        $gagal = back()->withInput($request->only('hp'));

        if (! $simpanan || ! $akun) {
            return $gagal->withErrors(['kode' => 'Kode tidak berlaku atau sudah kedaluwarsa. Minta kode baru.']);
        }
        if ($simpanan['salah'] >= 5) {
            Cache::forget($kunci);

            return $gagal->withErrors(['kode' => 'Terlalu banyak salah memasukkan kode. Minta kode baru.']);
        }
        if (! Hash::check($data['kode'], $simpanan['hash'])) {
            $simpanan['salah']++;
            Cache::put($kunci, $simpanan, now()->addMinutes(5));

            return $gagal->withErrors(['kode' => 'Kode salah. Periksa lagi.']);
        }

        $akun->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        Cache::forget($kunci);
        event(new PasswordReset($akun));

        return redirect()->route('login', ['peran' => $akun->role ?? 'konsumen'])
            ->with('sukses', 'Kata sandi baru tersimpan. Silakan masuk.');
    }
}
