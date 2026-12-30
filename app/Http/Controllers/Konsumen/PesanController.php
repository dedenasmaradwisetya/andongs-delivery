<?php

namespace App\Http\Controllers\Konsumen;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Support\DaftarRestoran;
use App\Support\DaftarTempat;
use App\Support\DriverSekitar;
use App\Support\Penugasan;
use App\Support\Voucher;
use App\Support\WilayahSubang;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

/**
 * Konsumen membuat pesanan: Jemput Dong, Beli Dong, Anter Dong.
 */
class PesanController extends Controller
{
    /** Status pesanan yang masih berjalan (belum selesai atau dibatalkan). */
    public const STATUS_BERJALAN = ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'];

    /** Batas pesanan berjalan bersamaan per konsumen untuk satu layanan. Atur di config/hayu.php (maks_order_aktif). */
    private function maksOrderAktif(string $layanan): int
    {
        $batas = config('hayu.maks_order_aktif', 1);

        return max(1, (int) (is_array($batas) ? ($batas[$layanan] ?? 1) : $batas));
    }

    /** Pesanan konsumen untuk layanan ini yang masih berjalan (order contoh dari seeder tidak dihitung). */
    private function orderBerjalan(int $konsumenId, string $layanan)
    {
        return Order::where('konsumen_id', $konsumenId)
            ->where('layanan', $layanan)
            ->where('dari_aplikasi', true)
            ->whereIn('status', self::STATUS_BERJALAN);
    }

    /** Pesan penolakan saat batas tercapai, menyebut kode pesanan yang masih berjalan. */
    private function pesanBatas(int $konsumenId, string $layanan): string
    {
        $maks = $this->maksOrderAktif($layanan);
        $nama = Order::LAYANAN[$layanan]['nama'];
        $kode = $this->orderBerjalan($konsumenId, $layanan)->latest('id')->value('kode');

        return $maks === 1
            ? 'Kamu masih punya pesanan '.$nama.' yang berjalan'.($kode ? ' ('.$kode.')' : '').'. Selesaikan atau batalkan dulu sebelum memesan lagi.'
            : 'Kamu sudah punya '.$maks.' pesanan '.$nama.' yang berjalan. Tunggu salah satunya selesai dulu, ya.';
    }

    /**
     * Pesanan kedua untuk layanan yang sama hanya diterima kalau SEARAH dengan pesanan yang sedang berjalan,
     * supaya driver tidak bolak-balik: titik ambil berdekatan, tujuan berdekatan, dan arah perjalanannya sama.
     * Angka batas ada di config/hayu.php (gabung_order). Jarak memakai garis lurus.
     */
    private function cekSearah(Validator $v, int $konsumenId, string $layanan, float $jLat, float $jLng, float $tLat, float $tLng): void
    {
        $berjalan = $this->orderBerjalan($konsumenId, $layanan)->get();
        if ($berjalan->isEmpty()) {
            return; // pesanan pertama: tidak ada yang dibandingkan
        }

        $batas = config('hayu.gabung_order', []);
        $maksJemput = (float) ($batas['maks_jarak_jemput_km'] ?? 1.5);
        $maksTujuan = (float) ($batas['maks_jarak_tujuan_km'] ?? 1.5);
        $maksSudut = (float) ($batas['maks_selisih_arah_derajat'] ?? 60);
        $titikAmbil = $layanan === 'food' ? 'restoran' : 'lokasi ambil';

        foreach ($berjalan as $o) {
            $info = ' Pesanan kedua harus searah dengan pesanan pertama ('.$o->kode.') supaya driver tidak bolak-balik.';

            $dJemput = Penugasan::jarakKm((float) $o->jemput_lat, (float) $o->jemput_lng, $jLat, $jLng);
            if ($dJemput > $maksJemput) {
                $v->errors()->add($layanan === 'food' ? 'resto' : 'alamat_jemput', ucfirst($titikAmbil).' kedua terlalu jauh dari '.$titikAmbil.' pesanan pertama ('.number_format($dJemput, 1, ',', '.').' km, maksimal '.number_format($maksJemput, 1, ',', '.').' km).'.$info);

                return;
            }

            $dTujuan = Penugasan::jarakKm((float) $o->tujuan_lat, (float) $o->tujuan_lng, $tLat, $tLng);
            if ($dTujuan > $maksTujuan) {
                $v->errors()->add('alamat_tujuan', 'Tujuan kedua terlalu jauh dari tujuan pesanan pertama ('.number_format($dTujuan, 1, ',', '.').' km, maksimal '.number_format($maksTujuan, 1, ',', '.').' km).'.$info);

                return;
            }

            // Arah perjalanan: selisih sudut antara ambil -> tujuan pesanan pertama dan kedua
            $s1 = self::sudut((float) $o->jemput_lat, (float) $o->jemput_lng, (float) $o->tujuan_lat, (float) $o->tujuan_lng);
            $s2 = self::sudut($jLat, $jLng, $tLat, $tLng);
            if ($s1 !== null && $s2 !== null) {
                $selisih = abs($s1 - $s2);
                $selisih = $selisih > 180 ? 360 - $selisih : $selisih;
                if ($selisih > $maksSudut) {
                    $v->errors()->add('alamat_tujuan', 'Arah perjalanannya berbeda (selisih '.round($selisih).'°, maksimal '.round($maksSudut).'°).'.$info);

                    return;
                }
            }
        }
    }

    /** Arah (derajat 0-360) dari titik 1 ke titik 2; null kalau jaraknya terlalu pendek untuk dinilai (< 300 m). */
    private static function sudut(float $lat1, float $lng1, float $lat2, float $lng2): ?float
    {
        if (Penugasan::jarakKm($lat1, $lng1, $lat2, $lng2) < 0.3) {
            return null;
        }
        $dy = $lat2 - $lat1;
        $dx = ($lng2 - $lng1) * cos(deg2rad(($lat1 + $lat2) / 2));

        return fmod(rad2deg(atan2($dx, $dy)) + 360, 360);
    }

    /** Pesanan searah yang masuk saat pesanan pertama sudah punya driver (belum dijemput): driver yang sama membawanya. */
    private function gabungKeDriverSama(Order $baru): void
    {
        if (! in_array($baru->layanan, ['food', 'send'], true)) {
            return;
        }

        $pertama = Order::where('konsumen_id', $baru->konsumen_id)
            ->where('layanan', $baru->layanan)
            ->where('id', '!=', $baru->id)
            ->where('dari_aplikasi', true)
            ->whereNotNull('driver_id')
            ->whereIn('status', ['diterima', 'menuju_jemput'])
            ->oldest('id')
            ->first();

        $profil = $pertama?->driver?->driver;
        if (! $pertama || ! $profil) {
            return;
        }

        $butuh = ($baru->isTunai() ? $baru->potonganAplikasi() : 0) + ($pertama->isTunai() ? $pertama->potonganAplikasi() : 0);
        if ($profil->saldo < $butuh) {
            return;
        }

        Order::whereKey($baru->id)->mencariDriver()->update([
            'driver_id' => $pertama->driver_id,
            'status' => 'diterima',
            'diterima_at' => now(),
        ]);
    }

    public function form(Request $request, string $layanan)
    {
        abort_unless(array_key_exists($layanan, Order::LAYANAN), 404);

        // Batas pesanan berjalan sudah tercapai: arahkan ke pesanan yang sedang berjalan
        $user = $request->user();
        if ($this->orderBerjalan($user->id, $layanan)->count() >= $this->maksOrderAktif($layanan)) {
            $aktif = $this->orderBerjalan($user->id, $layanan)->latest('id')->first();

            return redirect()
                ->route($aktif ? 'konsumen.order.show' : 'konsumen.dashboard', $aktif ? [$aktif] : [])
                ->with('gagal', $this->pesanBatas($user->id, $layanan));
        }

        $restoran = DaftarRestoran::semua(); // bawaan + restoran yang ditambahkan admin
        $resto = null;

        if ($layanan === 'food') {
            // Langkah 1: pilih restoran dulu
            if (! $request->filled('resto')) {
                return view('konsumen.pilih-resto', ['restoran' => $restoran]);
            }

            $resto = $restoran[(int) $request->query('resto')] ?? null;
            abort_unless($resto, 404);
            if (! DaftarRestoran::dalamArea($resto)) {
                return redirect()->route('konsumen.pesan', 'food')
                    ->with('gagal', 'Restoran / toko itu di luar area layanan. Andong’s saat ini melayani '.WilayahSubang::nama().'.');
            }
            $resto['index'] = (int) $request->query('resto');
        }

        // Tujuan dipilih dari beranda (tujuan populer): langsung terisi
        $titik = DaftarTempat::semua();
        $tujuanAwal = $layanan !== 'food' && $request->filled('tujuan') ? ($titik[(int) $request->query('tujuan')] ?? null) : null;

        return view('konsumen.pesan', [
            'layanan' => $layanan,
            'tujuanAwal' => $tujuanAwal,
            'info' => Order::LAYANAN[$layanan],
            'resto' => $resto,
            'titik' => $titik, // bawaan + tempat yang ditambahkan admin
            'peta' => [
                'mode' => 'pilih',
                'layanan' => $layanan,
                'pangkalan' => config('lokasi.pangkalan'),
                'resto' => $resto ? Arr::only($resto, ['nama', 'lat', 'lng']) : null,
                'tarif' => \App\Models\Pengaturan::tarif(), // diatur admin di menu Tarif & Promo
                // Pesanan kedua yang searah: ongkos digabung dengan pesanan pertama (dihitung ulang di layar)
                'gabung' => ($pertama = Order::pesananPertamaUntukGabung($user->id, $layanan)) && $pertama->punyaKoordinat() ? [
                    'kode' => $pertama->kode,
                    'ongkos' => (int) $pertama->ongkos,
                    'jemput' => [(float) $pertama->jemput_lat, (float) $pertama->jemput_lng],
                    'tujuan' => [(float) $pertama->tujuan_lat, (float) $pertama->tujuan_lng],
                    'tambah' => (int) config('hayu.gabung_order.biaya_titik_tambahan', 3000),
                ] : null,
                // Voucher untuk perkiraan potongan di layar (perhitungan final tetap di server)
                'voucher' => Voucher::untuk(! $resto || $resto['jenis'] === 'makan'),
                // Ikon motor driver di sekitar (diperbarui berkala lewat driverSekitar)
                'urlDriverSekitar' => route('konsumen.driver.sekitar'),
                'ikonMotor' => collect(array_keys(Driver::SVG_MOTOR))
                    ->mapWithKeys(fn ($jenis) => [$jenis => Driver::svgMotor($jenis, 22)]),
            ],
        ]);
    }

    /** Driver On Bid di sekitar titik jemput, untuk ikon motor di peta konsumen. */
    public function driverSekitar(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json(DriverSekitar::cari((float) $data['lat'], (float) $data['lng']));
    }

    public function simpan(Request $request, string $layanan)
    {
        abort_unless(array_key_exists($layanan, Order::LAYANAN), 404);
        $user = $request->user();

        if ($this->orderBerjalan($user->id, $layanan)->count() >= $this->maksOrderAktif($layanan)) {
            return back()->withInput()->with('gagal', $this->pesanBatas($user->id, $layanan));
        }

        $foto = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        $aturan = [
            'alamat_tujuan' => ['required', 'string', 'max:255'],
            'tujuan_lat' => ['required', 'numeric', 'between:-90,90'],
            'tujuan_lng' => ['required', 'numeric', 'between:-180,180'],
            'patokan_tujuan' => ['nullable', 'string', 'max:150'],
            'foto_tujuan' => $foto,
            'metode_bayar' => ['required', 'in:tunai,shopeepay,qris'],
            'voucher' => ['nullable', 'string', 'max:20'],
        ];

        if ($layanan === 'food') {
            $aturan += [
                'resto' => ['required', 'integer', 'min:0'],
                'jumlah' => ['required', 'array'],
                'jumlah.*' => ['nullable', 'integer', 'min:0', 'max:20'],
                'catatan' => ['nullable', 'string', 'max:200'],
            ];
        } else {
            $aturan += [
                'alamat_jemput' => ['required', 'string', 'max:255'],
                'jemput_lat' => ['required', 'numeric', 'between:-90,90'],
                'jemput_lng' => ['required', 'numeric', 'between:-180,180'],
                'patokan_jemput' => ['nullable', 'string', 'max:150'],
                'foto_jemput' => $foto,
            ];
        }

        $aturan['jarak_jalan'] = ['nullable', 'numeric', 'min:0', 'max:300'];

        if ($layanan === 'ride') {
            $aturan['catatan'] = ['nullable', 'string', 'max:200'];
        }

        if ($layanan === 'send') {
            $aturan += [
                'barang' => ['required', 'string', 'max:200'],
                'nama_penerima' => ['required', 'string', 'max:100'],
                'hp_penerima' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/'],
            ];
        }

        $restoran = DaftarRestoran::semua(); // bawaan + restoran yang ditambahkan admin

        // Menu / harga / status buka berubah selagi pelanggan memilih: jangan sampai pesanannya tertukar
        if ($layanan === 'food' && $request->filled('sidik')) {
            $dipilih = $restoran[(int) $request->resto] ?? null;
            if (! $dipilih || ! hash_equals(DaftarRestoran::sidik($dipilih), (string) $request->sidik)) {
                return redirect()->route('konsumen.pesan', 'food')
                    ->with('gagal', 'Punten, penjual baru saja mengubah daftar barang, harga, atau tutup. Pilih sekali lagi, nya.');
            }
        }

        $validator = validator($request->all(), $aturan, [
            'alamat_jemput.required' => 'Pilih lokasi jemput dulu.',
            'jemput_lat.required' => 'Pilih lokasi jemput dulu.',
            'alamat_tujuan.required' => 'Pilih lokasi tujuan dulu.',
            'tujuan_lat.required' => 'Pilih lokasi tujuan dulu.',
            'barang.required' => 'Tuliskan barang yang mau dikirim.',
            'hp_penerima.regex' => 'Nomor HP penerima harus diawali 08 dan berisi 10-14 angka.',
            'metode_bayar.required' => 'Pilih cara bayar.',
        ]);

        $validator->after(function (Validator $v) use ($request, $layanan, $restoran) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            // Semua titik harus di wilayah Kabupaten Subang
            if (! WilayahSubang::berisi((float) $request->tujuan_lat, (float) $request->tujuan_lng)) {
                $v->errors()->add('alamat_tujuan', 'Tujuan di luar area layanan. Andong’s saat ini melayani '.WilayahSubang::nama().'.');
            }

            if ($layanan === 'food') {
                $resto = $restoran[(int) $request->resto] ?? null;
                if (! $resto) {
                    $v->errors()->add('resto', 'Restoran / toko tidak ditemukan.');

                    return;
                }
                // Restoran di luar garis biru tidak dilayani, supaya driver tidak mengambil makanan ke luar area
                if (! DaftarRestoran::dalamArea($resto)) {
                    $v->errors()->add('resto', 'Restoran / toko di luar area layanan ('.WilayahSubang::nama().').');

                    return;
                }
                // Pesanan kedua (boleh beda resto) harus searah dengan pesanan yang sedang berjalan
                $this->cekSearah($v, $request->user()->id, 'food', (float) $resto['lat'], (float) $resto['lng'], (float) $request->tujuan_lat, (float) $request->tujuan_lng);

                // jumlah[0], jumlah[1], ... = urutan menu restoran
                $menuDipesan = array_filter(array_intersect_key((array) $request->jumlah, array_values($resto['menu'])));
                if (! $menuDipesan) {
                    $v->errors()->add('jumlah', 'Pilih minimal 1 barang.');
                }

                return;
            }

            if (! WilayahSubang::berisi((float) $request->jemput_lat, (float) $request->jemput_lng)) {
                $v->errors()->add('alamat_jemput', 'Lokasi jemput di luar area layanan ('.WilayahSubang::nama().').');
            }

            if ($layanan === 'send') {
                $this->cekSearah($v, $request->user()->id, 'send', (float) $request->jemput_lat, (float) $request->jemput_lng, (float) $request->tujuan_lat, (float) $request->tujuan_lng);
            }

            $jarak = Order::perkiraanJarakKm(
                ['lat' => (float) $request->jemput_lat, 'lng' => (float) $request->jemput_lng],
                ['lat' => (float) $request->tujuan_lat, 'lng' => (float) $request->tujuan_lng],
            );
            if ($jarak <= 0.5 && abs($request->jemput_lat - $request->tujuan_lat) < 0.002 && abs($request->jemput_lng - $request->tujuan_lng) < 0.002) {
                $v->errors()->add('alamat_tujuan', 'Lokasi tujuan terlalu dekat dengan lokasi jemput.');
            }
        });

        $data = $validator->validate();

        // ---------- Susun data order ----------
        $order = [
            'kode' => Order::buatKode(),
            'konsumen_id' => $user->id,
            'layanan' => $layanan,
            'alamat_tujuan' => $data['alamat_tujuan'],
            'tujuan_lat' => $data['tujuan_lat'],
            'tujuan_lng' => $data['tujuan_lng'],
            'patokan_tujuan' => $data['patokan_tujuan'] ?? null,
            'metode_bayar' => $data['metode_bayar'],
            'status' => 'mencari',
            'dari_aplikasi' => true,
        ];

        if ($layanan === 'food') {
            $resto = $restoran[(int) $data['resto']];
            $baris = [];
            $hargaMakanan = 0;
            $hematPromo = 0;
            foreach (array_keys($resto['menu']) as $i => $nama) {
                $harga = $resto['menu'][$nama];
                $coret = $resto['harga_coret'][$nama] ?? null; // harga normal sebelum promo resto
                $qty = (int) ($data['jumlah'][$i] ?? 0);
                if ($qty > 0) {
                    $baris[] = "{$qty}x {$nama} (".Order::rupiah($harga * $qty)
                        .($coret ? ', hemat '.Order::rupiah(($coret - $harga) * $qty) : '').')';
                    $hargaMakanan += $harga * $qty;
                    $hematPromo += $coret ? ($coret - $harga) * $qty : 0;
                }
            }
            if (filled($data['catatan'] ?? null)) {
                $baris[] = 'Catatan: '.$data['catatan'];
            }

            $order += [
                'alamat_jemput' => $resto['nama'],
                'restoran_id' => $resto['id'] ?? null,
                'jemput_lat' => $resto['lat'],
                'jemput_lng' => $resto['lng'],
                'detail' => implode("\n", $baris),
                'harga_makanan' => $hargaMakanan,
                'hemat_promo' => $hematPromo,
            ];
        } else {
            $order += [
                'alamat_jemput' => $data['alamat_jemput'],
                'jemput_lat' => $data['jemput_lat'],
                'jemput_lng' => $data['jemput_lng'],
                'patokan_jemput' => $data['patokan_jemput'] ?? null,
                'detail' => $layanan === 'send' ? $data['barang'] : ($data['catatan'] ?? null),
            ];

            if ($layanan === 'send') {
                $order['nama_penerima'] = $data['nama_penerima'];
                $order['hp_penerima'] = $data['hp_penerima'];
            }
        }

        // Jarak sungguhan lewat jalan (rute di peta), dicek kewajarannya di Order::jarakKm
        $order['jarak_km'] = Order::jarakKm(
            ['lat' => (float) $order['jemput_lat'], 'lng' => (float) $order['jemput_lng']],
            ['lat' => (float) $order['tujuan_lat'], 'lng' => (float) $order['tujuan_lng']],
            $data['jarak_jalan'] ?? null,
        );
        $order['ongkos'] = Order::hitungOngkos($order['jarak_km']);

        // Pesanan kedua yang searah: ongkos dihitung sebagai satu rute bersama pesanan pertama (lebih hemat)
        $pertama = Order::pesananPertamaUntukGabung($user->id, $layanan);
        if ($pertama && $pertama->punyaKoordinat()) {
            $order['ongkos'] = Order::ongkosGabungan(
                (int) $pertama->ongkos,
                ['lat' => (float) $pertama->jemput_lat, 'lng' => (float) $pertama->jemput_lng],
                ['lat' => (float) $order['jemput_lat'], 'lng' => (float) $order['jemput_lng']],
                ['lat' => (float) $pertama->tujuan_lat, 'lng' => (float) $pertama->tujuan_lng],
                ['lat' => (float) $order['tujuan_lat'], 'lng' => (float) $order['tujuan_lng']],
                (float) $order['jarak_km'],
            );
        }

        // Voucher (potongan dari Andong’s, pendapatan driver tetap dari ongkos penuh)
        if (filled($data['voucher'] ?? null)) {
            try {
                $voucher = Voucher::hitung($data['voucher'], $layanan, $order['ongkos'], (int) ($order['harga_makanan'] ?? 0), $layanan !== 'food' || $restoran[(int) $data['resto']]['jenis'] === 'makan');
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['voucher' => $e->getMessage()]);
            }
            $order['kode_voucher'] = $voucher['kode'];
            $order['diskon_voucher'] = $voucher['diskon'];
        }

        // Foto patokan (disimpan privat, hanya bisa dilihat pengguna yang login)
        foreach (['foto_jemput', 'foto_tujuan'] as $kolom) {
            if ($request->hasFile($kolom) && ($layanan !== 'food' || $kolom === 'foto_tujuan')) {
                $order[$kolom] = $request->file($kolom)->store('foto/patokan', 'local');
            }
        }

        $order = Order::create($order);

        // Pesanan searah ke-2: kalau pesanan pertama sudah punya driver (belum dijemput), driver yang sama membawanya
        $this->gabungKeDriverSama($order);

        if ($order->metode_bayar === 'qris') {
            return redirect()->route('konsumen.order.show', $order)
                ->with('sukses', 'Pesanan dibuat! Scan kode QRIS di bawah untuk membayar, lalu kami carikan driver terdekat.');
        }

        return redirect()->route('konsumen.order.show', $order)
            ->with('sukses', 'Pesanan dibuat! Kami sedang mencarikan driver terdekat.');
    }
}
