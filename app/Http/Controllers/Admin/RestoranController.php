<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ValidasiMenu;
use App\Http\Controllers\Controller;
use App\Models\MenuRestoran;
use App\Models\Order;
use App\Models\PengajuanRestoran;
use App\Models\Restoran;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin: restoran Hayu Food (tambah restoran apa saja, beserta menu & harganya).
 */
class RestoranController extends Controller
{
    use ValidasiMenu;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.restoran.index', [
            'q' => $q,
            'restoran' => Restoran::withCount(['menu', 'menu as menu_tersedia' => fn ($m) => $m->where('tersedia', true)])
                ->withMin(['menu as termurah' => fn ($m) => $m->where('tersedia', true)], 'harga')
                ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")
                    ->orWhere('alamat', 'like', "%{$q}%")
                    ->orWhereHas('menu', fn ($m) => $m->where('nama', 'like', "%{$q}%"))))
                ->orderByDesc('aktif')->orderBy('nama')->get(),
        ]);
    }

    public function create(Request $request)
    {
        // Dari pengajuan rumah makan yang disetujui: isi otomatis data dari formulir pemilik
        $pengajuan = $request->filled('pengajuan')
            ? PengajuanRestoran::where('status', 'disetujui')->whereNull('restoran_id')->find($request->integer('pengajuan'))
            : null;

        $r = new Restoran(['kategori' => $pengajuan->kategori ?? 'Aneka makanan']);
        if ($pengajuan) {
            $r->fill([
                'nama' => $pengajuan->nama_usaha,
                'alamat' => $pengajuan->alamat.', '.$pengajuan->kecamatan,
                'jam_buka' => $pengajuan->jam_buka,
                'sumber' => 'Pengajuan pemilik '.$pengajuan->nomor(),
            ]);
        }

        return view('admin.restoran.form', ['r' => $r, 'pengajuan' => $pengajuan]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $restoran = Restoran::create($data + ['dibuat_oleh' => $request->user()->id, 'aktif' => true]);

        // Tautkan ke pengajuan rumah makan (kalau restoran ini berasal dari pengajuan)
        if ($request->filled('pengajuan_id')) {
            PengajuanRestoran::whereKey($request->integer('pengajuan_id'))
                ->where('status', 'disetujui')->whereNull('restoran_id')
                ->update(['restoran_id' => $restoran->id]);
        }

        return redirect()->route('admin.restoran.show', $restoran)
            ->with('sukses', $restoran->nama.' ditambahkan. Sekarang tambahkan menu & harganya, restoran tampil di aplikasi setelah punya menu.');
    }

    public function show(Restoran $restoran)
    {
        $restoran->load('menu');

        return view('admin.restoran.show', [
            'r' => $restoran,
            'pesanan' => $restoran->jumlahPesanan(),
            'penjualan' => (int) Order::where('layanan', 'food')->where('status', 'selesai')
                ->where('alamat_jemput', $restoran->namaLengkap())->sum('harga_makanan'),
        ]);
    }

    public function edit(Restoran $restoran)
    {
        return view('admin.restoran.form', ['r' => $restoran]);
    }

    public function update(Request $request, Restoran $restoran)
    {
        $restoran->update($this->validasi($request));

        return redirect()->route('admin.restoran.show', $restoran)->with('sukses', 'Data '.$restoran->nama.' disimpan.');
    }

    /** Tutup sementara / buka kembali restoran (tidak tampil di aplikasi selama tutup). */
    public function ubahStatus(Restoran $restoran)
    {
        $restoran->update(['aktif' => ! $restoran->aktif]);

        return back()->with('sukses', $restoran->nama.($restoran->aktif ? ' dibuka kembali, tampil di aplikasi.' : ' ditutup sementara, tidak tampil di aplikasi.'));
    }

    public function tambahMenu(Request $request, Restoran $restoran)
    {
        $data = $this->validasiMenu($request, $restoran);
        $restoran->menu()->create($data + ['tersedia' => true]);

        return back()->with('sukses', 'Menu '.$data['nama'].' ditambahkan ke '.$restoran->nama.'.');
    }

    public function ubahMenu(Request $request, Restoran $restoran, MenuRestoran $menu)
    {
        abort_unless($menu->restoran_id === $restoran->id, 404);

        // Tombol cepat: tandai habis / tersedia
        if ($request->has('ubah_tersedia')) {
            $menu->update(['tersedia' => ! $menu->tersedia]);

            return back()->with('sukses', $menu->nama.($menu->tersedia ? ' tersedia lagi.' : ' ditandai habis.'));
        }

        $menu->update($this->validasiMenu($request, $restoran, $menu));

        return back()->with('sukses', 'Menu '.$menu->nama.' disimpan.');
    }

    public function hapusMenu(Restoran $restoran, MenuRestoran $menu)
    {
        abort_unless($menu->restoran_id === $restoran->id, 404);
        $menu->delete();

        return back()->with('sukses', 'Menu '.$menu->nama.' dihapus. Pesanan lama tidak berubah.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(Restoran::KATEGORI)],
            'jam_buka' => ['nullable', 'string', 'max:30'],
            'sumber' => ['nullable', 'string', 'max:120'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'lat.required' => 'Ketuk lokasi restoran di peta dulu.',
            'lng.required' => 'Ketuk lokasi restoran di peta dulu.',
        ]);

        if (! WilayahSubang::berisi((float) $data['lat'], (float) $data['lng'])) {
            back()->withErrors(['lat' => 'Titik itu di luar area layanan ('.\App\Support\WilayahSubang::nama().'). Pilih titik di dalam garis biru.'])->withInput()->throwResponse();
        }

        return $data;
    }
}
