<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    /** Persentase ongkos yang diterima driver (sisanya komisi aplikasi). */
    public const BAGIAN_DRIVER = 0.8;

    /** Nama layanan untuk ditampilkan. */
    public const LAYANAN = [
        'ride' => ['nama' => 'Jemput Dong', 'ikon' => '🛵', 'keterangan' => 'Jemput penumpang'],
        'food' => ['nama' => 'Beli Dong', 'ikon' => '🛍️', 'keterangan' => 'Pesan makanan & belanja'],
        'send' => ['nama' => 'Anter Dong', 'ikon' => '📦', 'keterangan' => 'Antar barang'],
    ];

    /** Pilihan alasan pembatalan oleh driver. */
    public const ALASAN_BATAL_UMUM = [
        'Pemesan tidak bisa dihubungi',
        'Lokasi jemput terlalu jauh',
        'Motor bermasalah / ban bocor',
        'Cuaca buruk / hujan deras',
    ];

    public const ALASAN_BATAL_LAYANAN = [
        'ride' => ['Penumpang lebih dari 1 orang', 'Penumpang minta dibatalkan'],
        'food' => ['Restoran / toko tutup', 'Pesanan habis', 'Antrean terlalu lama'],
        'send' => ['Barang terlalu besar / berat', 'Barang mencurigakan / terlarang'],
    ];

    public const ALASAN_LAINNYA = 'Lainnya';

    /** Urutan status yang dijalani driver. */
    public const ALUR_STATUS = ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan', 'selesai'];

    protected $fillable = [
        'kode', 'konsumen_id', 'driver_id', 'restoran_id', 'layanan',
        'alamat_jemput', 'jemput_lat', 'jemput_lng', 'patokan_jemput', 'foto_jemput',
        'alamat_tujuan', 'tujuan_lat', 'tujuan_lng', 'patokan_tujuan', 'foto_tujuan', 'detail', 'nama_penerima', 'hp_penerima',
        'jarak_km', 'ongkos', 'harga_makanan', 'metode_bayar', 'dibayar_at', 'status', 'diterima_at', 'dikonfirmasi_at', 'berangkat_at', 'selesai_at',
        'dari_aplikasi', 'rating', 'ulasan', 'dibatalkan_at',
        'kode_voucher', 'diskon_voucher', 'hemat_promo', 'tip', 'tip_at', 'dibatalkan_oleh', 'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'konsumen_id' => 'integer',
            'driver_id' => 'integer',
            'jarak_km' => 'decimal:1',
            'jemput_lat' => 'float',
            'jemput_lng' => 'float',
            'tujuan_lat' => 'float',
            'tujuan_lng' => 'float',
            'ongkos' => 'integer',
            'harga_makanan' => 'integer',
            'diterima_at' => 'datetime',
            'dikonfirmasi_at' => 'datetime',
            'berangkat_at' => 'datetime',
            'selesai_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
            'dibayar_at' => 'datetime',
            'dari_aplikasi' => 'boolean',
            'rating' => 'integer',
            'tip' => 'integer',
            'tip_at' => 'datetime',
        ];
    }

    // ---------- Relasi ----------

    public function konsumen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'konsumen_id');
    }

    /** Mitra usaha tempat pesanan Beli Dong dibeli. */
    public function restoran(): BelongsTo
    {
        return $this->belongsTo(Restoran::class, 'restoran_id');
    }

    /** Sebutan sesuai jenis usahanya: "restoran" / "warung" / "apotek", "makanan" / "belanjaan". */
    public function sebutan(string $kunci): string
    {
        return $this->restoran?->sebutan($kunci) ?? Restoran::JENIS['makan'][$kunci];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /** Pesan chat driver <-> konsumen. */
    public function pesanChat(): HasMany
    {
        return $this->hasMany(PesanChat::class);
    }

    /** Jumlah pesan dari konsumen yang belum dibaca driver. */
    public function jumlahChatBelumDibaca(): int
    {
        return $this->pesanChat()
            ->where('pengirim_id', $this->konsumen_id)
            ->whereNull('dibaca_at')
            ->where('created_at', '<=', now())
            ->count();
    }

    /** Jumlah pesan dari driver yang belum dibaca konsumen. */
    public function jumlahChatBelumDibacaKonsumen(): int
    {
        if (! $this->driver_id) {
            return 0;
        }

        return $this->pesanChat()
            ->where('pengirim_id', $this->driver_id)
            ->whereNull('dibaca_at')
            ->where('created_at', '<=', now())
            ->count();
    }

    /** Chat hanya bisa dipakai selama order dikerjakan. */
    public function bisaChat(): bool
    {
        return in_array($this->status, ['diterima', 'menuju_jemput', 'dalam_perjalanan'], true);
    }

    /** Riwayat pembatalan order ini (bisa lebih dari 1 driver). */
    public function pembatalan(): HasMany
    {
        return $this->hasMany(PembatalanOrder::class);
    }

    // ---------- Query siap pakai ----------

    /** Order yang masih menunggu driver. */
    public function scopeMencariDriver(Builder $query): void
    {
        $query->where('status', 'mencari')->whereNull('driver_id')
            // pesanan QRIS baru dicarikan driver setelah dibayar
            ->where(fn ($q) => $q->where('metode_bayar', '!=', 'qris')->orWhereNotNull('dibayar_at'));
    }

    /** Order yang sedang dikerjakan (belum selesai). */
    public function scopeAktif(Builder $query): void
    {
        $query->whereIn('status', ['diterima', 'menuju_jemput', 'dalam_perjalanan']);
    }

    /**
     * Order lain yang digabung dengan order ini: driver, pemesan dan layanan sama, masih berjalan.
     * Driver mengambil semuanya berurutan, lalu mengantar sekali jalan (tidak bolak-balik).
     */
    public function saudaraGabungan(): \Illuminate\Support\Collection
    {
        if (! $this->driver_id) {
            return collect();
        }

        return self::where('driver_id', $this->driver_id)
            ->where('konsumen_id', $this->konsumen_id)
            ->where('layanan', $this->layanan)
            ->where('id', '!=', $this->id)
            ->aktif()
            ->oldest('id')
            ->get();
    }

    /** Order ini belum boleh diambil: masih ada order gabungan sebelumnya yang belum diambil. */
    public function menungguGiliranAmbil(): bool
    {
        return $this->status === 'diterima'
            && $this->saudaraGabungan()->contains(fn ($o) => $o->id < $this->id && in_array($o->status, ['diterima', 'menuju_jemput'], true));
    }

    /** Masih ada order gabungan yang belum diambil, jadi belum boleh berangkat mengantar. */
    public function masihAdaYangBelumDiambil(): bool
    {
        return $this->saudaraGabungan()->contains(fn ($o) => in_array($o->status, ['diterima', 'menuju_jemput'], true));
    }

    /** Titik antar sama dengan order lain (alamat sama atau berjarak < 150 m): selesai bersamaan. */
    public function tujuanSama(self $lain): bool
    {
        return $this->alamat_tujuan === $lain->alamat_tujuan
            || \App\Support\Penugasan::jarakKm((float) $this->tujuan_lat, (float) $this->tujuan_lng, (float) $lain->tujuan_lat, (float) $lain->tujuan_lng) < 0.15;
    }

    /**
     * Ongkos digabung: satu kali pengantaran untuk beberapa order. Null kalau order ini tidak digabung.
     *
     * @return array{jumlah:int, ongkos:int, pendapatan:int, potongan:int, tunai:int, ke_saldo:int}|null
     */
    public function totalGabungan(): ?array
    {
        $semua = $this->saudaraGabungan()->push($this);
        if ($semua->count() < 2) {
            return null;
        }

        return [
            'jumlah' => $semua->count(),
            'ongkos' => (int) $semua->sum('ongkos'),
            'pendapatan' => (int) $semua->sum(fn ($o) => $o->pendapatanDriver()),
            'potongan' => (int) $semua->sum(fn ($o) => $o->potonganAplikasi()),
            'tunai' => (int) $semua->filter(fn ($o) => $o->isTunai())->sum(fn ($o) => $o->totalBayar()),
            'ke_saldo' => (int) $semua->reject(fn ($o) => $o->isTunai())->sum(fn ($o) => $o->masukKeSaldo()),
        ];
    }

    /**
     * Rute gabungan: driver membawa 2 order searah dari pemesan yang sama (layanan sama).
     * Hasilnya titik bernomor: titik ambil lebih dulu (1, 2), lalu titik antar. Tujuan yang sama
     * atau berdekatan (< 150 m) digabung jadi satu titik, jadi pemesan dengan alamat sama = 3 titik
     * (resto A, resto B, tujuan), dan kalau tujuannya berbeda = 4 titik.
     * Kosong kalau order ini tidak digabung dengan order lain.
     *
     * @return array<int, array{no:int, jenis:string, judul:string, alamat:string, kode:array, id:?int, selesai:bool}>
     */
    public function rutaGabungan(): array
    {
        if (! $this->driver_id) {
            return [];
        }

        $semua = $this->saudaraGabungan()->push($this)->sortBy('id')->values();

        if ($semua->count() < 2) {
            return [];
        }

        $ruta = [];
        $no = 1;
        foreach ($semua as $o) {
            $ruta[] = [
                'no' => $no++, 'jenis' => 'ambil', 'judul' => $o->labelJemput(), 'alamat' => (string) $o->alamat_jemput,
                'kode' => [$o->kode], 'id' => $o->id, 'selesai' => $o->status === 'dalam_perjalanan',
            ];
        }

        $tujuan = [];
        foreach ($semua as $o) {
            $ketemu = false;
            foreach ($tujuan as &$t) {
                if ($t['alamat'] === $o->alamat_tujuan
                    || \App\Support\Penugasan::jarakKm((float) $t['lat'], (float) $t['lng'], (float) $o->tujuan_lat, (float) $o->tujuan_lng) < 0.15) {
                    $t['kode'][] = $o->kode;
                    $ketemu = true;
                    break;
                }
            }
            unset($t);
            if (! $ketemu) {
                $tujuan[] = ['alamat' => (string) $o->alamat_tujuan, 'lat' => $o->tujuan_lat, 'lng' => $o->tujuan_lng, 'kode' => [$o->kode]];
            }
        }

        foreach ($tujuan as $t) {
            $ruta[] = ['no' => $no++, 'jenis' => 'antar', 'judul' => 'Antar ke', 'alamat' => $t['alamat'], 'kode' => $t['kode'], 'id' => null, 'selesai' => false];
        }

        return $ruta;
    }

    // ---------- Info tampilan ----------

    public function namaLayanan(): string
    {
        return self::LAYANAN[$this->layanan]['nama'];
    }

    public function ikonLayanan(): string
    {
        return self::LAYANAN[$this->layanan]['ikon'];
    }

    /** Label lokasi jemput, beda-beda per layanan. */
    public function labelJemput(): string
    {
        return match ($this->layanan) {
            'food' => ucfirst($this->sebutan('tempat')),
            'send' => 'Ambil barang di',
            default => 'Jemput di',
        };
    }

    /** Judul untuk kolom detail, beda-beda per layanan. */
    public function labelDetail(): string
    {
        return match ($this->layanan) {
            'food' => 'Pesanan '.$this->sebutan('barang'),
            'send' => 'Barang yang dikirim',
            default => 'Catatan penumpang',
        };
    }

    /** Label status yang mudah dipahami, disesuaikan layanannya. */
    public function labelStatus(): string
    {
        if ($this->menungguBayar()) {
            return 'Menunggu pembayaran QRIS';
        }

        return match ($this->status) {
            'mencari' => 'Mencari driver',
            'diterima' => 'Order diterima, siap berangkat',
            'menuju_jemput' => match ($this->layanan) {
                'food' => 'Menuju '.$this->sebutan('tempat'),
                'send' => 'Menuju lokasi pengambilan',
                default => 'Menuju lokasi penumpang',
            },
            'dalam_perjalanan' => match ($this->layanan) {
                'food' => 'Mengantar '.$this->sebutan('barang'),
                'send' => 'Mengantar barang',
                default => 'Mengantar penumpang',
            },
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        };
    }

    /** Status berikutnya dalam alur, atau null kalau sudah selesai. */
    public function statusBerikutnya(): ?string
    {
        $posisi = array_search($this->status, self::ALUR_STATUS, true);

        if ($posisi === false || $posisi >= count(self::ALUR_STATUS) - 1) {
            return null;
        }

        return self::ALUR_STATUS[$posisi + 1];
    }

    /** Teks tombol untuk maju ke status berikutnya. */
    public function labelTombolLanjut(): ?string
    {
        return match ($this->status) {
            'diterima' => match ($this->layanan) {
                'food' => '🛵 Berangkat ke '.ucfirst($this->sebutan('tempat')),
                'send' => '🛵 Berangkat Ambil Barang',
                default => '🛵 Berangkat Jemput',
            },
            'menuju_jemput' => match ($this->layanan) {
                'food' => ucfirst($this->sebutan('barang')).' sudah diambil',
                'send' => 'Barang sudah diambil',
                default => 'Penumpang sudah dijemput',
            },
            'dalam_perjalanan' => 'Selesaikan pesanan',
            default => null,
        };
    }

    /** Daftar alasan batal yang sesuai dengan layanan order ini. */
    public function pilihanAlasanBatal(): array
    {
        return array_merge(
            self::ALASAN_BATAL_LAYANAN[$this->layanan] ?? [],
            self::ALASAN_BATAL_UMUM,
            [self::ALASAN_LAINNYA],
        );
    }

    /** Order hanya bisa dibatalkan driver sebelum penumpang dijemput / barang diambil. */
    public function bisaDibatalkanDriver(): bool
    {
        return in_array($this->status, ['diterima', 'menuju_jemput'], true);
    }

    /** Konsumen boleh membatalkan selama driver belum berangkat. */
    public function bisaDibatalkanKonsumen(): bool
    {
        return in_array($this->status, ['mencari', 'diterima'], true);
    }

    /** Order selesai yang belum diberi bintang oleh konsumen. */
    public function bisaDinilai(): bool
    {
        return $this->status === 'selesai' && $this->driver_id && ! $this->rating;
    }

    /** Pemesan boleh memberi tip sekali, setelah pesanan selesai dan ada drivernya. */
    public function bisaDiberiTip(): bool
    {
        return $this->status === 'selesai' && $this->driver_id && (int) $this->tip === 0;
    }

    /** Status untuk konsumen (sudut pandang pemesan). */
    public function labelStatusKonsumen(): string
    {
        if ($this->menungguBayar()) {
            return 'Menunggu pembayaran QRIS';
        }

        return match ($this->status) {
            'mencari' => 'Mencari driver terdekat…',
            'diterima' => 'Driver ditemukan, sedang menghubungimu',
            'menuju_jemput' => match ($this->layanan) {
                'food' => 'Driver menuju '.$this->sebutan('tempat'),
                'send' => 'Driver menuju lokasi pengambilan',
                default => 'Driver menuju lokasimu',
            },
            'dalam_perjalanan' => match ($this->layanan) {
                'food' => ucfirst($this->sebutan('barang')).' sedang diantar',
                'send' => 'Barang sedang diantar',
                default => 'Dalam perjalanan ke tujuan',
            },
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        };
    }

    /** Driver sudah menghubungi pemesan lewat chat? Syarat sebelum berangkat. */
    public function sudahKonfirmasi(): bool
    {
        return $this->dikonfirmasi_at !== null;
    }

    /** Uang yang diterima driver dari order ini. */
    public function pendapatanDriver(): int
    {
        return (int) round($this->ongkos * self::BAGIAN_DRIVER);
    }

    /** Total yang dibayar konsumen. */
    /** Komisi aplikasi = ongkos - bagian driver (20%). */
    public function potonganAplikasi(): int
    {
        return $this->ongkos - $this->pendapatanDriver();
    }

    /** Cara bayar yang tersedia (ShopeePay & QRIS masih MODE SIMULASI). */
    public const METODE_BAYAR = [
        'tunai' => ['label' => '💵 Tunai', 'nama' => 'Tunai'],
        'shopeepay' => ['label' => '🟠 ShopeePay', 'nama' => 'ShopeePay'],
        'qris' => ['label' => '🔳 QRIS', 'nama' => 'QRIS'],
    ];

    public function isTunai(): bool
    {
        return ! in_array($this->metode_bayar, ['shopeepay', 'qris'], true);
    }

    public function labelBayar(): string
    {
        return self::METODE_BAYAR[$this->metode_bayar ?? 'tunai']['label'] ?? '💵 Tunai';
    }

    public function namaBayar(): string
    {
        return self::METODE_BAYAR[$this->metode_bayar ?? 'tunai']['nama'] ?? 'Tunai';
    }

    /** Pesanan QRIS yang belum dibayar: belum dicarikan driver. */
    public function menungguBayar(): bool
    {
        return $this->metode_bayar === 'qris' && $this->dibayar_at === null && $this->status === 'mencari';
    }

    /**
     * Isi kode QR (MODE SIMULASI, bukan QRIS sungguhan): kode pesanan + total,
     * cukup untuk dipindai dan dicocokkan di layar.
     */
    public function isiQris(): string
    {
        return 'ANDONGS|QRIS-SIMULASI|'.$this->kode.'|'.$this->totalBayar();
    }

    /** Uang yang masuk ke saldo saat order non-tunai (ShopeePay / QRIS) selesai (bagian driver + talangan makanan). */
    public function masukKeSaldo(): int
    {
        return $this->pendapatanDriver() + (int) $this->harga_makanan;
    }

    /** Total sebelum voucher (ongkos + makanan). */
    public function totalSebelumVoucher(): int
    {
        return (int) $this->ongkos + (int) $this->harga_makanan;
    }

    /** Yang dibayar pemesan: ongkos + makanan - potongan voucher. */
    public function totalBayar(): int
    {
        return max(0, $this->totalSebelumVoucher() - (int) $this->diskon_voucher);
    }

    public function pakaiVoucher(): bool
    {
        return (int) $this->diskon_voucher > 0;
    }

    /** URL foto patokan titik jemput / tujuan (null kalau belum ada). */
    public function urlFotoJemput(): ?string
    {
        return $this->foto_jemput ? route('foto', ['path' => Str::after($this->foto_jemput, 'foto/')]) : null;
    }

    public function urlFotoTujuan(): ?string
    {
        return $this->foto_tujuan ? route('foto', ['path' => Str::after($this->foto_tujuan, 'foto/')]) : null;
    }

    /** Ada foto/keterangan patokan yang bisa ditunjukkan ke driver? */
    public function punyaPatokan(): bool
    {
        return (bool) ($this->foto_jemput || $this->foto_tujuan || $this->patokan_jemput || $this->patokan_tujuan);
    }

    /** Apakah order ini punya koordinat (untuk ditampilkan di peta). */
    public function punyaKoordinat(): bool
    {
        return $this->jemput_lat && $this->jemput_lng && $this->tujuan_lat && $this->tujuan_lng;
    }

    /** Data ringkas untuk peta (dipakai JavaScript). */
    public function untukPeta(): array
    {
        return [
            'id' => $this->id,
            'layanan' => $this->layanan,
            'ikon' => $this->ikonLayanan(),
            'nama' => $this->namaLayanan(),
            'status' => $this->status,
            'label_status' => $this->labelStatus(),
            'label_jemput' => $this->labelJemput(),
            'jemput' => ['lat' => $this->jemput_lat, 'lng' => $this->jemput_lng, 'nama' => $this->alamat_jemput],
            'tujuan' => ['lat' => $this->tujuan_lat, 'lng' => $this->tujuan_lng, 'nama' => $this->alamat_tujuan],
            'pendapatan' => self::rupiah($this->pendapatanDriver()),
            'url' => route('driver.order.show', $this),
        ];
    }

    // ---------- Helper ----------

    /** Format angka ke Rupiah, contoh: 15000 -> Rp15.000 */
    public static function rupiah(int|float $angka): string
    {
        return 'Rp'.number_format($angka, 0, ',', '.');
    }

    /**
     * Tarif: tarif dasar untuk km pertama, lalu tambahan per km (bawaan Rp8.000 untuk 2 km, lalu Rp2.500/km).
     * Angkanya diatur admin di menu Tarif & Promo.
     */
    public static function hitungOngkos(float $jarakKm): int
    {
        $tarif = Pengaturan::tarif();
        $ongkos = $tarif['dasar'] + max(0, $jarakKm - $tarif['kmDasar']) * $tarif['perKm'];

        return (int) (ceil($ongkos / 500) * 500); // dibulatkan ke 500 terdekat ke atas
    }

    /**
     * Pesanan pertama yang bisa digabung dengan pesanan baru: layanan sama, milik pemesan yang sama,
     * dari aplikasi, dan belum dijemput / diambil. Hanya Beli Dong dan Anter Dong.
     */
    public static function pesananPertamaUntukGabung(int $konsumenId, string $layanan): ?self
    {
        if (! in_array($layanan, ['food', 'send'], true)) {
            return null;
        }

        return self::where('konsumen_id', $konsumenId)
            ->where('layanan', $layanan)
            ->where('dari_aplikasi', true)
            ->whereIn('status', ['mencari', 'diterima', 'menuju_jemput'])
            ->oldest('id')
            ->first();
    }

    /**
     * Ongkos pesanan KEDUA yang digabung: rute dihitung sekali jalan
     * (ambil 1 -> ambil 2 -> antar), ditambah biaya titik ambil tambahan.
     * Ongkos kedua = tarif gabungan - ongkos pesanan pertama, tidak kurang dari biaya tambahan
     * dan tidak pernah lebih mahal dari tarif normal pesanan kedua. Angka sama dengan hitungan di layar (pesan-konsumen.js).
     *
     * @param  array{lat:float,lng:float}  $jemput1  titik ambil pesanan pertama
     * @param  array{lat:float,lng:float}  $jemput2  titik ambil pesanan kedua
     * @param  array{lat:float,lng:float}  $tujuan1
     * @param  array{lat:float,lng:float}  $tujuan2
     * @param  float  $kmAntar2  jarak ambil 2 -> tujuan 2 (lewat jalan)
     */
    public static function ongkosGabungan(int $ongkosPertama, array $jemput1, array $jemput2, array $tujuan1, array $tujuan2, float $kmAntar2): int
    {
        $tambah = (int) config('hayu.gabung_order.biaya_titik_tambahan', 3000);

        $kmAmbil = self::perkiraanJarakKm($jemput1, $jemput2);
        $beda = \App\Support\Penugasan::jarakKm((float) $tujuan1['lat'], (float) $tujuan1['lng'], (float) $tujuan2['lat'], (float) $tujuan2['lng']) >= 0.15;
        $kmTujuan = $beda ? self::perkiraanJarakKm($tujuan1, $tujuan2) : 0.0;

        $gabungan = self::hitungOngkos($kmAmbil + $kmAntar2 + $kmTujuan) + $tambah;
        $normal2 = self::hitungOngkos($kmAntar2);

        return min($normal2, max($tambah, $gabungan - $ongkosPertama));
    }

    /**
     * Perkiraan jarak lewat jalan: jarak lurus (rumus Haversine) dikali 1,3.
     * $a dan $b berisi ['lat' => ..., 'lng' => ...]
     */
    public static function perkiraanJarakKm(array $a, array $b): float
    {
        $r = 6371; // jari-jari bumi (km)
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;
        $lurus = 2 * $r * asin(sqrt($h));

        return max(0.5, round($lurus * 1.3, 1));
    }

    /**
     * Jarak dipakai untuk ongkos: jarak sungguhan lewat jalan (dari rute OSRM di peta) kalau masuk akal,
     * kalau tidak ada / tidak wajar pakai perkiraan (jarak lurus x 1,3).
     * Batas wajar: tidak lebih pendek dari jarak lurus, tidak lebih dari 3x jarak lurus + 1 km.
     */
    public static function jarakKm(array $a, array $b, $jarakJalan = null): float
    {
        $lurus = self::perkiraanJarakKm($a, $b) / 1.3;

        if (is_numeric($jarakJalan) && $jarakJalan >= $lurus * 0.95 && $jarakJalan <= $lurus * 3 + 1) {
            return max(0.5, round((float) $jarakJalan, 1));
        }

        return self::perkiraanJarakKm($a, $b);
    }

    /** Membuat kode order unik, contoh: HY-261127-A1B2C */
    public static function buatKode(): string
    {
        return 'HY-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
    }
}
