<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Keluhan;
use App\Models\Order;
use App\Models\Tempat;
use App\Models\User;
use App\Notifications\DriverDitolak;
use App\Support\DaftarRestoran;
use App\Support\DaftarTempat;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin: beranda (ringkasan + peta langsung), verifikasi driver baru, wilayah layanan.
 */
class AdminController extends Controller
{
    public function dashboard()
    {
        $selesai = fn () => Order::where('status', 'selesai');
        $komisi = fn ($q) => (int) round($q->sum('ongkos') * (1 - Order::BAGIAN_DRIVER));

        // Grafik 7 hari terakhir: order selesai & komisi aplikasi per hari
        $awal = today()->subDays(6);
        $perHari = $selesai()->where('selesai_at', '>=', $awal)->get(['ongkos', 'selesai_at'])
            ->groupBy(fn ($o) => $o->selesai_at->toDateString());
        $grafik = collect(range(6, 0))->map(function ($mundur) use ($perHari) {
            $tgl = today()->subDays($mundur);
            $order = $perHari->get($tgl->toDateString(), collect());

            return [
                'tanggal' => $tgl,
                'jumlah' => $order->count(),
                'komisi' => (int) round($order->sum('ongkos') * (1 - Order::BAGIAN_DRIVER)),
            ];
        });

        return view('admin.dashboard', [
            'angka' => [
                'driver' => User::where('role', 'driver')->count(),
                'driverOnBid' => Driver::where('status', 'online')->count(),
                'verifikasi' => Driver::where('status_verifikasi', 'menunggu')->count()
                    + Driver::where('status_verifikasi', 'disetujui')->whereNotNull('dokumen_diperbarui_at')->count(),
                'konsumen' => User::where('role', 'konsumen')->count(),
                'konsumenBaru' => User::where('role', 'konsumen')->where('created_at', '>=', now()->subDays(7))->count(),
                'orderHariIni' => Order::where('dari_aplikasi', true)->whereDate('created_at', today())->count(),
                'orderBerjalan' => Order::whereIn('status', ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'])->count(),
                'mencari' => Order::where('status', 'mencari')->count(),
                'selesaiHariIni' => $selesai()->whereDate('selesai_at', today())->count(),
                'komisiHariIni' => $komisi($selesai()->whereDate('selesai_at', today())),
                'komisiBulanIni' => $komisi($selesai()->where('selesai_at', '>=', now()->startOfMonth())),
                'keluhanBaru' => Keluhan::where('status', 'baru')->count(),
            ],
            'grafik' => $grafik,
            'orderBerjalan' => Order::with(['konsumen', 'driver'])
                ->whereIn('status', ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'])
                ->latest()->take(6)->get(),
            'keluhanBaru' => Keluhan::with('pelapor')->where('status', 'baru')->latest()->take(5)->get(),
            'peta' => ['url' => route('admin.peta'), 'pusat' => config('lokasi.pangkalan')],
        ]);
    }

    /** Data peta langsung (diperbarui tiap 10 detik): driver On Bid & pesanan yang mencari driver. */
    public function petaLangsung()
    {
        $driver = Driver::with('user:id,name')
            ->where('status', 'online')
            ->get()
            ->filter(fn (Driver $d) => $d->punyaPosisiGps())
            ->map(fn (Driver $d) => [
                'nama' => $d->user?->name, 'plat' => $d->plat_nomor,
                'lat' => (float) $d->lat, 'lng' => (float) $d->lng,
                'sibuk' => Order::where('driver_id', $d->user_id)->aktif()->exists(),
                'url' => route('admin.driver.show', $d->user_id),
            ])->values();

        $order = Order::where('status', 'mencari')->whereNotNull('jemput_lat')->latest()->take(50)->get()
            ->map(fn (Order $o) => [
                'kode' => $o->kode, 'layanan' => $o->namaLayanan(), 'ikon' => $o->ikonLayanan(),
                'lat' => (float) $o->jemput_lat, 'lng' => (float) $o->jemput_lng,
                'alamat' => $o->alamat_jemput, 'url' => route('admin.pesanan.show', $o),
            ]);

        return response()->json(['driver' => $driver, 'order' => $order]);
    }

    /** Daftar driver menunggu / disetujui / ditolak verifikasi. */
    public function daftarVerifikasi(Request $request)
    {
        $tab = in_array($request->query('tab'), ['menunggu', 'pembaruan', 'disetujui', 'ditolak'], true) ? $request->query('tab') : 'menunggu';
        $pembaruan = fn () => Driver::where('status_verifikasi', 'disetujui')->whereNotNull('dokumen_diperbarui_at');

        $jumlah = Driver::selectRaw('status_verifikasi, count(*) as total')->groupBy('status_verifikasi')->pluck('total', 'status_verifikasi');
        $jumlah['pembaruan'] = $pembaruan()->count();

        return view('admin.verifikasi', [
            'tab' => $tab,
            'drivers' => ($tab === 'pembaruan' ? $pembaruan() : Driver::where('status_verifikasi', $tab))
                ->with('user')->latest('updated_at')->get(),
            'jumlah' => $jumlah,
        ]);
    }

    /** Setujui / tolak dokumen driver. */
    public function verifikasi(Request $request, Driver $driver)
    {
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['setujui', 'tolak'])],
            'catatan' => ['nullable', 'required_if:aksi,tolak', 'string', 'max:300'],
        ], [
            'catatan.required_if' => 'Tulis alasan penolakan supaya driver tahu apa yang harus diperbaiki.',
        ]);

        $setuju = $data['aksi'] === 'setujui';
        $pembaruan = $driver->menungguPembaruanDokumen();

        $driver->update([
            'status_verifikasi' => $setuju ? 'disetujui' : 'ditolak',
            'catatan_verifikasi' => $setuju ? null : $data['catatan'],
            'diverifikasi_at' => now(),
            'dokumen_diperbarui_at' => null,
            // Driver yang ditolak tidak boleh tetap On Bid
            'status' => $setuju ? $driver->status : 'offline',
        ]);

        // Beri tahu driver lewat email kalau ditolak (gagal kirim tidak menggagalkan keputusan admin)
        if (! $setuju) {
            try {
                $driver->user->notify(new DriverDitolak($data['catatan']));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('sukses', $driver->user->name.match (true) {
            $setuju && $pembaruan => ': dokumen baru disetujui.',
            $setuju => ' disetujui. Sekarang bisa On Bid.',
            default => ' ditolak. Driver tidak bisa masuk ke aplikasi, diberi tahu lewat email, dan bisa daftar ulang.',
        });
    }

    /** Wilayah layanan: batas Kabupaten Subang, titik populer, restoran Beli Dong. */
    public function wilayah()
    {
        $titik = DaftarTempat::semua();
        $restoran = DaftarRestoran::semua();

        // Seberapa sering tiap titik dipakai sebagai jemput / tujuan
        $pakai = fn (string $nama) => Order::where('alamat_jemput', $nama)->orWhere('alamat_tujuan', $nama)->count();

        return view('admin.wilayah', [
            'titik' => collect($titik)->map(fn ($t) => $t + ['dipakai' => $pakai($t['nama'])])->sortByDesc('dipakai')->values(),
            'restoran' => collect($restoran)->map(fn ($r) => $r + [
                'dipakai' => Order::where('layanan', 'food')->where('alamat_jemput', $r['nama'])->count(),
            ]),
            'peta' => [
                'pusat' => config('lokasi.pangkalan'),
                'titik' => collect($titik)->map(fn ($t) => ['nama' => $t['nama'], 'lat' => $t['lat'], 'lng' => $t['lng'], 'baru' => $t['id'] !== null])->values(),
                'cariUrl' => 'https://photon.komoot.io/api/',
                'restoran' => collect($restoran)->map(fn ($r) => ['nama' => $r['nama'], 'lat' => $r['lat'], 'lng' => $r['lng']])->values(),
            ],
            'radius' => config('hayu.radius_jemput_km'),
            'namaWilayah' => WilayahSubang::nama(),
            'areaKhusus' => WilayahSubang::adaAreaKhusus(),
            'kecamatan' => WilayahSubang::daftarKecamatan(),
        ]);
    }

    /** Admin membatasi area layanan ke satu kecamatan: cukup ketik namanya. */
    public function simpanWilayah(Request $request)
    {
        $data = $request->validate(['kecamatan' => ['required', 'string', 'max:60']], [
            'kecamatan.required' => 'Ketik nama kecamatannya dulu.',
        ]);

        $kecamatan = WilayahSubang::cariKecamatan($data['kecamatan']);
        if (! $kecamatan) {
            return back()->withErrors(['kecamatan' => 'Kecamatan "'.$data['kecamatan'].'" tidak ada di Kabupaten Subang. Pilih dari daftar yang muncul.'])->withInput();
        }

        WilayahSubang::simpan($kecamatan, $request->user()->id);

        // Tempat populer & restoran yang tertinggal di luar area baru tetap tampil, tapi order ke sana ditolak
        $luar = collect(DaftarTempat::semua())->merge(DaftarRestoran::semua())
            ->filter(fn ($t) => ! WilayahSubang::berisi((float) $t['lat'], (float) $t['lng']))->count();

        return redirect()->route('admin.wilayah')->with('sukses', 'Area layanan sekarang: '.WilayahSubang::nama().'. Garis biru dan batas pemesanan sudah berubah.'
            .($luar ? " {$luar} tempat/restoran ada di luar area baru, jadi tidak bisa dipesan." : ''));
    }

    public function kembalikanWilayah()
    {
        WilayahSubang::kembalikanKeKabupaten();

        return redirect()->route('admin.wilayah')->with('sukses', 'Area layanan dikembalikan ke seluruh Kabupaten Subang.');
    }

    /** Admin menambah tempat populer: ketik nama, ketuk titiknya di peta. */
    public function simpanTempat(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(Tempat::KATEGORI)],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'lat.required' => 'Ketuk lokasi tempatnya di peta dulu.',
            'lng.required' => 'Ketuk lokasi tempatnya di peta dulu.',
        ]);

        if (! WilayahSubang::berisi((float) $data['lat'], (float) $data['lng'])) {
            return back()->withErrors(['lat' => 'Titik itu di luar area layanan ('.WilayahSubang::nama().'). Pilih titik di dalam garis biru.'])->withInput();
        }

        $nama = trim($data['nama']);
        $sudahAda = collect(DaftarTempat::semua())->contains(fn ($t) => strcasecmp(\Illuminate\Support\Str::before($t['nama'], ','), $nama) === 0);
        if ($sudahAda) {
            return back()->withErrors(['nama' => 'Tempat "'.$nama.'" sudah ada di daftar.'])->withInput();
        }

        $tempat = Tempat::create($data + ['dibuat_oleh' => $request->user()->id]);

        return back()->with('sukses', '📍 '.$tempat->nama.' ditambahkan. Sekarang muncul di pilihan & pencarian alamat konsumen.');
    }

    public function hapusTempat(Tempat $tempat)
    {
        $tempat->delete();

        return back()->with('sukses', $tempat->nama.' dihapus dari daftar tempat. Pesanan lama yang memakai tempat ini tidak berubah.');
    }
}
