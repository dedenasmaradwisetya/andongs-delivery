<?php

namespace App\Http\Controllers;

use App\Models\PengajuanRestoran;
use App\Models\Restoran;
use App\Models\User;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Formulir "Daftarkan Usaha" untuk pemilik rumah makan, warung kelontong, apotek, dan toko lain.
 * Sekaligus membuat akun pemilik (role resto). Akun baru bisa masuk setelah admin menyetujui restorannya.
 */
class DaftarRestoranController extends Controller
{
    public function form()
    {
        return view('info.daftar-resto');
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama_usaha' => ['required', 'string', 'max:100'],
            'nama_pemilik' => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/', 'unique:users,no_hp'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'alamat' => ['required', 'string', 'max:200'],
            'kecamatan' => ['required', Rule::in(PengajuanRestoran::KECAMATAN)],
            'kategori' => ['required', Rule::in(Restoran::KATEGORI)],
            'no_izin' => ['nullable', 'required_if:kategori,Apotek', 'string', 'max:60'],
            'jam_buka' => ['nullable', 'string', 'max:30'],
            'contoh_menu' => ['required', 'string', 'min:5', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:300'],
            'setuju' => ['accepted'],
        ], [
            'whatsapp.regex' => 'Nomor WhatsApp harus diawali 08 dan berisi 10-14 angka.',
            'no_izin.required_if' => 'Apotek wajib mencantumkan nomor izin (SIA / NIB).',
            'whatsapp.unique' => 'Nomor HP ini sudah terdaftar. Satu nomor hanya untuk satu akun.',
            'email.unique' => 'Email ini sudah terdaftar. Pakai email lain, atau masuk kalau sudah punya akun.',
            'lat.required' => 'Ketuk lokasi usahamu di peta.',
            'kecamatan.in' => 'Pilih kecamatan di Kabupaten Subang.',
            'contoh_menu.required' => 'Tuliskan minimal satu menu atau produk beserta harganya.',
            'setuju.accepted' => 'Centang persetujuan dulu.',
        ]);

        // Batas terluas = kabupaten. Area kecamatan pilihan admin bisa berubah, jadi tidak menghalangi pendaftaran.
        if (! WilayahSubang::berisiKabupaten((float) $data['lat'], (float) $data['lng'])) {
            return back()->withErrors(['lat' => 'Titik itu di luar Kabupaten Subang. Pilih lokasi usahamu di peta.'])->withInput($request->except('password', 'password_confirmation'));
        }

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['nama_pemilik'], 'email' => $data['email'], 'no_hp' => $data['whatsapp'],
                'role' => 'resto', 'password' => $data['password'],
            ]);
            PengajuanRestoran::create(collect($data)->except(['setuju', 'email', 'password'])->all() + ['status' => 'baru', 'user_id' => $user->id]);

            return $user;
        });

        $request->session()->put('menunggu_resto_id', $user->id);

        return redirect()->route('daftar.resto.status');
    }

    /** Status pendaftaran resto tanpa login: menunggu, disetujui, atau ditolak. */
    public function status(Request $request)
    {
        $user = $this->pendaftar($request);

        return $user
            ? view('auth.status-resto', ['user' => $user, 'p' => $user->pengajuanRestoran, 'disetujui' => (bool) $user->restoran])
            : redirect()->route('login', ['peran' => 'resto']);
    }

    /** Daftar ulang setelah ditolak: akun lama dihapus supaya email & nomor yang sama bisa dipakai lagi. */
    public function daftarUlang(Request $request)
    {
        $user = $this->pendaftar($request);
        if (! $user || $user->restoran || $user->pengajuanRestoran?->status !== 'ditolak') {
            return redirect()->route('login', ['peran' => 'resto']);
        }
        $lama = $user->pengajuanRestoran;
        $user->delete(); // riwayat pengajuannya tetap tersimpan untuk admin
        $request->session()->forget('menunggu_resto_id');

        return redirect()->route('info.daftar-resto')
            ->withInput($lama->only('nama_usaha', 'nama_pemilik', 'whatsapp', 'alamat', 'kecamatan', 'kategori', 'jam_buka', 'no_izin', 'contoh_menu', 'catatan', 'lat', 'lng') + ['email' => $user->email])
            ->with('sukses', 'Silakan perbaiki datanya, buat password baru, lalu kirim lagi.');
    }

    /** Akun resto yang barusan mendaftar / mencoba masuk di browser ini. */
    private function pendaftar(Request $request): ?User
    {
        $user = User::with('restoran', 'pengajuanRestoran')->find($request->session()->get('menunggu_resto_id'));

        return $user?->isResto() ? $user : null;
    }
}
