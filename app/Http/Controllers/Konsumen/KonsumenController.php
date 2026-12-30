<?php

namespace App\Http\Controllers\Konsumen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Driver;
use App\Support\DaftarRestoran;
use App\Support\DaftarTempat;
use App\Support\Voucher;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Halaman konsumen: beranda, daftar pesanan, dan profil.
 */
class KonsumenController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('konsumen.dashboard', [
            'orderBerjalan' => $user->orderSebagaiKonsumen()
                ->whereIn('status', ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'])
                ->with('driver.driver')->latest()->get(),
            'belumDinilai' => $user->orderSebagaiKonsumen()
                ->where('status', 'selesai')->whereNotNull('driver_id')->whereNull('rating')
                ->where('dari_aplikasi', true)
                ->with('driver')->latest('selesai_at')->limit(2)->get(),
            // Isi tambahan beranda supaya tidak kosong: tujuan populer, restoran, promo, riwayat
            // (hanya yang di dalam area layanan; nomor urut asli dipertahankan karena dipakai di tautan)
            'tujuanPopuler' => array_slice(array_filter(DaftarTempat::semua(), fn ($t) => WilayahSubang::berisi((float) $t['lat'], (float) $t['lng'])), 0, 8, true),
            'restoranPilihan' => array_slice(array_filter(DaftarRestoran::semua(), DaftarRestoran::dalamArea(...)), 0, 6, true),
            'voucher' => Voucher::daftar(),
            'pesananTerakhir' => $user->orderSebagaiKonsumen()->where('status', 'selesai')
                ->latest('selesai_at')->limit(3)->get(),
            'driverSiap' => Driver::where('status', 'online')->where('status_verifikasi', 'disetujui')->count(),
            'jumlahSelesai' => $user->orderSebagaiKonsumen()->where('status', 'selesai')->count(),
        ]);
    }

    /** Daftar semua pesanan: berjalan, selesai, dibatalkan. */
    public function pesanan(Request $request)
    {
        $tab = in_array($request->query('tab'), ['selesai', 'batal'], true) ? $request->query('tab') : 'berjalan';

        $status = match ($tab) {
            'selesai' => ['selesai'],
            'batal' => ['dibatalkan'],
            default => ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'],
        };

        $query = fn () => $request->user()->orderSebagaiKonsumen();

        return view('konsumen.pesanan', [
            'tab' => $tab,
            'orders' => $query()->whereIn('status', $status)->with('driver')->latest()->paginate(8)->withQueryString(),
            'jumlah' => [
                'berjalan' => $query()->whereIn('status', ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'])->count(),
                'selesai' => $query()->where('status', 'selesai')->count(),
                'batal' => $query()->where('status', 'dibatalkan')->count(),
            ],
            'totalBelanja' => (int) $query()->where('status', 'selesai')->sum('ongkos')
                + (int) $query()->where('status', 'selesai')->sum('harga_makanan'),
        ]);
    }

    public function profil(Request $request)
    {
        return view('konsumen.profil', ['user' => $request->user()]);
    }

    public function simpanProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-14 angka.',
        ]);

        if ($request->hasFile('foto')) {
            if ($user->foto) {
                Storage::disk('local')->delete($user->foto);
            }
            $data['foto'] = $request->file('foto')->store('foto/profil', 'local');
        } else {
            unset($data['foto']);
        }

        $user->update($data);

        return back()->with('sukses', 'Profil berhasil disimpan.');
    }
}
