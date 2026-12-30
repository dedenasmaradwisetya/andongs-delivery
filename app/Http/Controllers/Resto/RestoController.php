<?php

namespace App\Http\Controllers\Resto;

use App\Http\Controllers\Concerns\ValidasiMenu;
use App\Http\Controllers\Controller;
use App\Models\MenuRestoran;
use App\Models\Restoran;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;

/**
 * Halaman mitra usaha (rumah makan, warung, apotek, toko): beranda (buka/tutup, pesanan masuk), menu & harga, riwayat pesanan, profil.
 * Pemilik hanya bisa menyentuh restorannya sendiri: restoran selalu diambil dari akun yang login.
 */
class RestoController extends Controller
{
    use ValidasiMenu;

    public function dashboard(Request $request)
    {
        $r = $this->resto($request);
        $selesai = fn () => $r->pesanan()->where('status', 'selesai');

        return view('resto.dashboard', [
            'r' => $r,
            'menuTersedia' => $r->menu()->where('tersedia', true)->count(),
            'dalamArea' => WilayahSubang::berisi($r->lat, $r->lng),
            'berjalan' => $this->terlihat($r)->whereNotIn('status', ['selesai', 'dibatalkan'])->with(['konsumen', 'driver.driver'])->oldest('id')->get(),
            'hariIni' => [
                'jumlah' => $selesai()->whereDate('selesai_at', today())->count(),
                'penjualan' => (int) $selesai()->whereDate('selesai_at', today())->sum('harga_makanan'),
            ],
            'total' => ['jumlah' => $selesai()->count(), 'penjualan' => (int) $selesai()->sum('harga_makanan')],
        ]);
    }

    /** Buka / tutup restoran. Kalau admin menutup restoran, pemilik tidak bisa membukanya sendiri. */
    public function ubahBuka(Request $request)
    {
        $r = $this->resto($request);
        if (! $r->aktif) {
            return back()->with('gagal', 'Usahamu sedang ditutup admin. Hubungi admin untuk membukanya lagi.');
        }
        $r->update(['buka' => ! $r->buka]);

        return back()->with('sukses', $r->buka ? 'Usahamu dibuka. Pelanggan bisa memesan lagi.' : 'Usahamu ditutup. Pelanggan tidak bisa memesan sampai kamu buka lagi.');
    }

    public function menu(Request $request)
    {
        return view('resto.menu', ['r' => $this->resto($request)->load('menu')]);
    }

    public function tambahMenu(Request $request)
    {
        $r = $this->resto($request);
        $data = $this->validasiMenu($request, $r);
        $r->menu()->create($data + ['tersedia' => true]);

        return redirect()->route('resto.menu')->with('sukses', $data['nama'].' ditambahkan.');
    }

    public function ubahMenu(Request $request, MenuRestoran $menu)
    {
        $r = $this->menuMilik($request, $menu);
        if ($request->has('ubah_tersedia')) {
            $menu->update(['tersedia' => ! $menu->tersedia]);

            return redirect()->route('resto.menu')->with('sukses', $menu->nama.($menu->tersedia ? ' tersedia lagi.' : ' ditandai habis.'));
        }
        $menu->update($this->validasiMenu($request, $r, $menu));

        return redirect()->route('resto.menu')->with('sukses', $menu->nama.' disimpan.');
    }

    public function hapusMenu(Request $request, MenuRestoran $menu)
    {
        $this->menuMilik($request, $menu);
        $menu->delete();

        return redirect()->route('resto.menu')->with('sukses', $menu->nama.' dihapus. Pesanan lama tidak berubah.');
    }

    public function pesanan(Request $request)
    {
        return view('resto.pesanan', [
            'orders' => $this->terlihat($this->resto($request))->with(['konsumen', 'driver.driver'])->latest('id')->paginate(10),
        ]);
    }

    public function profil(Request $request)
    {
        return view('resto.profil', ['r' => $this->resto($request), 'user' => $request->user()]);
    }

    public function simpanProfil(Request $request)
    {
        $data = $request->validate(['jam_buka' => ['nullable', 'string', 'max:30']]);
        $this->resto($request)->update($data);

        return redirect()->route('resto.profil')->with('sukses', 'Jam buka disimpan.');
    }

    private function resto(Request $request): Restoran
    {
        return $request->user()->restoran ?? abort(403, 'Usahamu belum disetujui admin.');
    }

    private function menuMilik(Request $request, MenuRestoran $menu): Restoran
    {
        $r = $this->resto($request);
        abort_unless($menu->restoran_id === $r->id, 404);

        return $r;
    }

    /** Pesanan QRIS yang belum dibayar belum perlu dilihat resto. */
    private function terlihat(Restoran $r)
    {
        return $r->pesanan()->where(fn ($q) => $q->where('metode_bayar', '!=', 'qris')->orWhereNotNull('dibayar_at'));
    }
}
