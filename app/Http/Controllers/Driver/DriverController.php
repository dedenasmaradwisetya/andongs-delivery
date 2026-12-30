<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Models\PembatalanOrder;
use App\Models\User;
use App\Support\OrderContoh;
use App\Support\Penugasan;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Halaman driver: beranda (on bid), riwayat pendapatan, dan profil.
 */
class DriverController extends Controller
{
    /** Cek order masuk (dipanggil berkala oleh beranda saat On Bid). */
    public function cekOrderMasuk(Request $request)
    {
        $hasil = Penugasan::untuk($request->user());

        if ($hasil['order']) {
            session()->flash('sukses', Penugasan::pesanMasuk($hasil['order']));
            session()->flash('orderBaru', true);

            return response()->json(['url' => route('driver.order.show', $hasil['order'])]);
        }

        return response()->json(['url' => null, 'alasan' => $hasil['alasan']]);
    }

    /** Beranda driver: status on bid, order aktif, dan order masuk otomatis. */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $profil = $user->driver;

        $orderAktif = Order::where('driver_id', $user->id)
            ->aktif()
            ->with('konsumen')
            // order gabungan: yang masih harus diambil dikerjakan dulu (berurutan), baru yang sudah dibawa
            ->orderByRaw("CASE status WHEN 'menuju_jemput' THEN 0 WHEN 'diterima' THEN 1 ELSE 2 END")
            ->oldest('id')
            ->first();

        // Order masuk otomatis: kalau On Bid & tidak membawa order, sistem langsung menugaskan 1 order
        if ($profil->isOnline() && ! $orderAktif) {
            $hasil = Penugasan::untuk($user);
            if ($hasil['order']) {
                return redirect()->route('driver.order.show', $hasil['order'])
                    ->with('sukses', Penugasan::pesanMasuk($hasil['order']))
                    ->with('orderBaru', true);
            }
        }

        $selesaiHariIni = Order::where('driver_id', $user->id)
            ->where('status', 'selesai')
            ->whereDate('selesai_at', today());

        // Data untuk peta di beranda
        $peta = [
            'mode' => $orderAktif ? 'aktif' : ($profil->isOnline() ? 'online' : 'offline'),
            'pangkalan' => $profil->posisi(),
            // On Bid tanpa order: ketuk peta -> motor jalan lewat jalan raya ke titik itu
            'bisaJalan' => $profil->isOnline() && ! $orderAktif,
            'urlPosisi' => route('driver.posisi'),
            'ikonMotor' => Driver::svgMotor($profil->jenis_motor),
            'order' => $orderAktif?->punyaKoordinat() ? $orderAktif->untukPeta() : null,
            'orderMasuk' => [],
            'wilayahPilihan' => $profil->wilayahOrder(),
            'kecamatan' => WilayahSubang::daftarKecamatan(),
        ];

        return view('driver.dashboard', [
            'peta' => $peta,
            'profil' => $profil,
            'orderAktif' => $orderAktif,
            'wilayahPilihan' => $profil->wilayahOrder(),
            'daftarKecamatan' => array_keys(WilayahSubang::daftarKecamatan()),
            'namaWilayah' => WilayahSubang::nama(),
            // Admin membatasi ke satu kecamatan yang tidak dipilih driver: tidak akan ada order
            'pilihanBentrok' => WilayahSubang::adaAreaKhusus() && $profil->wilayahOrder()
                && ! in_array(\Illuminate\Support\Str::after(WilayahSubang::nama(), 'Kecamatan '), $profil->wilayahOrder(), true),
            'alasanKosong' => isset($hasil) ? $hasil['alasan'] : null,
            'jumlahHariIni' => (clone $selesaiHariIni)->count(),
            'pendapatanHariIni' => $this->pendapatan($selesaiHariIni->sum('ongkos')),
        ]);
    }

    /** Tombol On Bid / Off Bid. */
    public function ubahStatus(Request $request)
    {
        $user = $request->user();
        $profil = $user->driver;

        if ($profil->isOnline()) {
            if (Order::where('driver_id', $user->id)->aktif()->exists()) {
                return back()->with('gagal', 'Selesaikan dulu order yang sedang berjalan sebelum Off Bid.');
            }

            $profil->update(['status' => 'offline']);

            return back()->with('sukses', 'Hatur nuhun! Kamu sekarang Off Bid. Istirahat heula nya (dulu ya) 🙏');
        }

        // Driver baru harus diverifikasi admin dulu (SIM, STNK, KTP)
        if (! $profil->terverifikasi()) {
            return redirect()->route('driver.dashboard')->with('gagal', $profil->ditolak()
                ? 'Punten, dokumenmu ditolak admin. Unggah ulang di Profil › Pengaturan, lalu tunggu verifikasi.'
                : 'Punten, akunmu masih diverifikasi admin (SIM, STNK, KTP). Antosan sakedap, nya.');
        }

        if (! $profil->shopeePayTerhubung()) {
            return redirect()->route('driver.dompet')
                ->with('gagal', 'Hubungkan ShopeePay dulu sebelum On Bid. Saldo ShopeePay dipakai untuk potongan biaya order tunai.');
        }

        $profil->update(['status' => 'online']);

        // Langsung coba tugaskan order
        $hasil = Penugasan::untuk($user);
        if ($hasil['order']) {
            return redirect()->route('driver.order.show', $hasil['order'])
                ->with('sukses', Penugasan::pesanMasuk($hasil['order']))
                ->with('orderBaru', true);
        }

        return redirect()->route('driver.dashboard')
            ->with('sukses', 'Mangga! Kamu sekarang On Bid. Antosan sakedap (tunggu sebentar), order masuk otomatis.');
    }

    /** Driver memilih kecamatan tempat ia mau menerima order (kosong = semua area layanan). */
    public function simpanWilayahOrder(Request $request)
    {
        $data = $request->validate([
            'wilayah' => ['nullable', 'array'],
            'wilayah.*' => ['string', Rule::in(array_keys(WilayahSubang::daftarKecamatan()))],
        ], ['wilayah.*.in' => 'Ada kecamatan yang tidak dikenal. Pilih dari daftar.']);

        // Kolom belum ada: jangan sampai halaman error, beri tahu perintahnya
        if (! Schema::hasColumn('drivers', 'wilayah_order')) {
            return back()->with('gagal', 'Fitur wilayah order belum aktif. Jalankan dulu: php artisan migrate');
        }

        $pilihan = array_values(array_unique($data['wilayah'] ?? []));
        $request->user()->driver->update(['wilayah_order' => $pilihan ?: null]);

        return redirect()->route('driver.dashboard')->with('sukses', $pilihan
            ? 'Wilayah order disimpan: '.implode(', ', $pilihan).'. Berlaku untuk order berikutnya.'
            : 'Kamu sekarang menerima order dari semua area layanan.');
    }

    /** Mode demo: membuat order contoh, karena halaman konsumen belum ada. */
    public function simulasiOrder()
    {
        abort_unless(config('hayu.mode_demo'), 404);

        $konsumen = User::where('role', 'konsumen')->inRandomOrder()->first();

        if (! $konsumen) {
            return back()->with('gagal', 'Belum ada akun konsumen. Jalankan: php artisan db:seed');
        }

        OrderContoh::buat($konsumen);

        // Beranda akan langsung menugaskan order ini (kalau kamu On Bid)
        return redirect()->route('driver.dashboard');
    }

    /** Riwayat order selesai & ringkasan pendapatan. */
    public function riwayat(Request $request)
    {
        $user = $request->user();

        $selesai = fn () => Order::where('driver_id', $user->id)->where('status', 'selesai');

        $tab = $request->query('tab') === 'batal' ? 'batal' : 'selesai';
        $pembatalan = PembatalanOrder::where('driver_id', $user->id);

        return view('driver.riwayat', [
            'tab' => $tab,
            'orders' => $tab === 'selesai'
                ? $selesai()->with('konsumen')->latest('selesai_at')->paginate(8)
                : null,
            'daftarBatal' => $tab === 'batal'
                ? (clone $pembatalan)->with('order.konsumen')->latest()->paginate(8)->withQueryString()
                : null,
            'jumlahBatal' => (clone $pembatalan)->count(),
            'pendapatanHariIni' => $this->pendapatan($selesai()->whereDate('selesai_at', today())->sum('ongkos')),
            'pendapatanMingguIni' => $this->pendapatan(
                $selesai()->whereBetween('selesai_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('ongkos')
            ),
            'pendapatanTotal' => $this->pendapatan($selesai()->sum('ongkos')),
            'jumlahTotal' => $selesai()->count(),
            'mingguan' => $this->rekapMingguan($selesai()),
        ]);
    }

    /**
     * Rekap pendapatan per minggu (Senin - Minggu), 8 minggu terakhir, terbaru di atas.
     *
     * @return \Illuminate\Support\Collection<int, array{mulai: \Illuminate\Support\Carbon, sampai: \Illuminate\Support\Carbon, pendapatan: int, jumlah: int}>
     */
    private function rekapMingguan($query)
    {
        $awal = now()->startOfWeek()->subWeeks(7);
        $order = $query->where('selesai_at', '>=', $awal)->get(['ongkos', 'selesai_at']);

        return collect(range(0, 7))->map(function ($i) use ($order) {
            $mulai = now()->startOfWeek()->subWeeks($i);
            $sampai = $mulai->copy()->endOfWeek();
            $minggu = $order->filter(fn ($o) => $o->selesai_at->between($mulai, $sampai));

            return [
                'mulai' => $mulai,
                'sampai' => $sampai,
                'pendapatan' => $this->pendapatan($minggu->sum('ongkos')),
                'jumlah' => $minggu->count(),
            ];
        });
    }

    /** Profil ringkas (seperti halaman profil Grab): rating, penyelesaian, menu akun. */
    public function profil(Request $request)
    {
        $user = $request->user();

        $selesai = fn () => Order::where('driver_id', $user->id)->where('status', 'selesai');
        $batal = fn () => PembatalanOrder::where('driver_id', $user->id);

        // Persentase penyelesaian = order selesai / (selesai + dibatalkan driver)
        $penyelesaian = function ($dari) use ($selesai, $batal): ?int {
            $jumlahSelesai = $selesai()->where('selesai_at', '>=', $dari)->count();
            $jumlahBatal = $batal()->where('created_at', '>=', $dari)->count();
            $total = $jumlahSelesai + $jumlahBatal;

            return $total ? (int) floor($jumlahSelesai / $total * 100) : null;
        };

        $dinilai = $selesai()->whereNotNull('rating');

        return view('driver.profil', [
            'user' => $user,
            'profil' => $user->driver,
            'rating' => (clone $dinilai)->avg('rating'),
            'jumlahRating' => (clone $dinilai)->count(),
            'penyelesaianHarian' => $penyelesaian(today()),
            'penyelesaianMingguan' => $penyelesaian(today()->subDays(6)),
            'totalSelesai' => $selesai()->count(),
            'ulasanTerbaru' => $selesai()->whereNotNull('rating')->with('konsumen')->latest('selesai_at')->limit(3)->get(),
        ]);
    }

    /** Terima posisi GPS dari browser driver (dikirim berkala selama On Bid). */
    public function simpanPosisi(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $request->user()->driver->update([
            'lat' => $data['lat'],
            'lng' => $data['lng'],
            'posisi_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'di_subang' => WilayahSubang::berisi((float) $data['lat'], (float) $data['lng']),
            'wilayah' => WilayahSubang::nama(),
        ]);
    }

    /** Unggah ulang dokumen (SIM, STNK, KTP) kalau ditolak / masih menunggu. */
    public function simpanDokumen(Request $request)
    {
        $profil = $request->user()->driver;
        $sudahTerverifikasi = $profil->terverifikasi();

        $aturan = [];
        foreach (array_keys(Driver::DOKUMEN) as $kolom) {
            // wajib kalau belum pernah diunggah
            $aturan[$kolom] = [$profil->{$kolom} ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        }
        $request->validate($aturan, [], Driver::DOKUMEN);

        if ($sudahTerverifikasi && ! collect(array_keys(Driver::DOKUMEN))->contains(fn ($k) => $request->hasFile($k))) {
            return back()->with('gagal', 'Pilih dulu foto dokumen yang mau diperbarui.');
        }

        // Driver baru / ditolak: menunggu verifikasi (belum bisa On Bid).
        // Driver terverifikasi memperbarui dokumen (mis. SIM diperpanjang): tetap bisa On Bid, admin memeriksa dokumen barunya.
        $data = $sudahTerverifikasi
            ? ['dokumen_diperbarui_at' => now()]
            : ['status_verifikasi' => 'menunggu', 'catatan_verifikasi' => null];
        foreach (array_keys(Driver::DOKUMEN) as $kolom) {
            if ($request->hasFile($kolom)) {
                if ($profil->{$kolom}) {
                    Storage::disk('local')->delete($profil->{$kolom});
                }
                $data[$kolom] = $request->file($kolom)->store('foto/dokumen/'.$profil->user_id, 'local');
            }
        }
        $profil->update($data);

        return back()->with('sukses', $sudahTerverifikasi
            ? 'Hatur nuhun, dokumen baru terkirim. Admin akan memeriksanya, kamu tetap bisa On Bid.'
            : 'Hatur nuhun, dokumen terkirim. Admin akan memeriksanya.');
    }

    /** Halaman pengaturan (ikon gear): ubah identitas, foto, dan motor. */
    public function pengaturan(Request $request)
    {
        return view('driver.pengaturan', [
            'user' => $request->user(),
            'profil' => $request->user()->driver,
        ]);
    }

    public function simpanProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/', Rule::unique('users', 'no_hp')->ignore($user->id)],
            'plat_nomor' => ['required', 'string', 'max:15'],
            'merk_motor' => ['required', 'string', 'max:50'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-14 angka.',
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar. Satu nomor hanya untuk satu akun.',
        ]);

        $dataUser = [
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
        ];

        // Foto profil (disimpan privat, hanya bisa dilihat user yang login)
        if ($request->hasFile('foto')) {
            if ($user->foto) {
                Storage::disk('local')->delete($user->foto);
            }
            $dataUser['foto'] = $request->file('foto')->store('foto/profil', 'local');
        }

        $user->update($dataUser);

        $user->driver->update([
            'plat_nomor' => strtoupper($data['plat_nomor']),
            'merk_motor' => $data['merk_motor'],
            'jenis_motor' => Driver::tebakJenis($data['merk_motor']), // ikon peta ikut merk motor
        ]);

        return back()->with('sukses', 'Hatur nuhun, profil berhasil disimpan.');
    }

    /** Pendapatan driver = 80% dari total ongkos. */
    private function pendapatan(mixed $totalOngkos): int
    {
        return (int) round((float) $totalOngkos * Order::BAGIAN_DRIVER);
    }
}
