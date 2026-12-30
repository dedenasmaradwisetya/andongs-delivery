<?php

namespace App\Models;

use App\Support\WilayahSubang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Driver extends Model
{
    protected $fillable = [
        'user_id', 'plat_nomor', 'merk_motor', 'jenis_motor', 'status', 'shopeepay_hp',
        'lat', 'lng', 'posisi_at', 'wilayah_order',
        'status_verifikasi', 'catatan_verifikasi', 'diverifikasi_at', 'dokumen_diperbarui_at', 'foto_sim', 'foto_stnk', 'foto_ktp',
    ];

    /** Dokumen wajib saat mendaftar jadi driver. */
    public const DOKUMEN = [
        'foto_sim' => 'SIM C',
        'foto_stnk' => 'STNK motor',
        'foto_ktp' => 'KTP',
    ];

    // "saldo" sengaja tidak fillable: hanya boleh diubah lewat App\Support\Dompet
    protected function casts(): array
    {
        return [
            'saldo' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
            'posisi_at' => 'datetime',
            'wilayah_order' => 'array',
            'diverifikasi_at' => 'datetime',
            'dokumen_diperbarui_at' => 'datetime',
        ];
    }

    /** Jenis motor => label yang tampil di form. */
    public const JENIS_MOTOR = [
        'matic' => 'Matic',
        'bebek' => 'Bebek',
        'sport' => 'Sport',
    ];

    /** Kata kunci merk/tipe motor untuk menebak jenisnya. */
    public const KATA_KUNCI = [
        'sport' => ['ninja', 'r15', 'r25', 'r6', 'cbr', 'cb150', 'cb 150', 'gsx', 'mt-', 'mt15', 'mt 15', 'mt25', 'vixion', 'xabre', 'byson', 'megapro', 'verza', 'tiger', 'rx-king', 'rx king', 'klx', 'crf', 'wr155', 'duke', 'rc ', 'z250', 'w175', 'sonic', 'satria'],
        'bebek' => ['supra', 'jupiter', 'revo', 'vega', 'blade', 'smash', 'shogun', 'karisma', 'kharisma', 'astrea', 'grand', 'mx king', 'f1z', 'force', 'axelo'],
        'matic' => ['beat', 'vario', 'scoopy', 'nmax', 'n-max', 'pcx', 'aerox', 'mio', 'fino', 'genio', 'lexi', 'xmax', 'adv', 'spacy', 'freego', 'gear', 'filano', 'grand filano', 'fazzio', 'nex', 'address', 'skywave', 'spin', 'stylo', 'vespa'],
    ];

    /** Gambar motor per jenis (SVG 64x64, warna putih). */
    public const SVG_MOTOR = [
        'matic' => '<circle cx="15" cy="49" r="7" fill="none" stroke-width="4"/> <circle cx="49" cy="49" r="7" fill="none" stroke-width="4"/> <path d="M7 45 C7 37 12 34 20 34 L33 34 L33 42 L24 42 C22 39 18 38 14 39 C10 40 8 42 7 45 Z" stroke-width="1"/> <rect x="24" y="40" width="18" height="4" rx="1.5" stroke-width="1"/> <path d="M40 44 L43 27 L48 25 L50 27 L47 42 C46 44 44 45 42 45 Z" stroke-width="1"/> <path d="M45 24 L47 18 M42 18 L52 17" fill="none" stroke-width="3"/> <circle cx="27" cy="11" r="6"/> <path d="M27 17 L25 31" fill="none" stroke-width="5"/> <path d="M26 21 L43 19" fill="none" stroke-width="3.5"/> <path d="M25 31 L33 32 L34 40" fill="none" stroke-width="4"/>',
        'bebek' => '<circle cx="13" cy="48" r="8" fill="none" stroke-width="4"/> <circle cx="51" cy="48" r="8" fill="none" stroke-width="4"/> <path d="M5 37 L9 32 L33 32 L34 36 L30 40 L18 40 C16 38 12 37 9 38 Z" stroke-width="1"/> <path d="M20 40 L34 40 L36 46 L30 49 L22 48 Z" stroke-width="1"/> <path d="M33 38 C38 38 40 34 43 28" fill="none" stroke-width="5"/> <path d="M41 27 L49 24 L51 29 L45 32 Z" stroke-width="1"/> <path d="M47 29 L51 48" fill="none" stroke-width="3.5"/> <path d="M45 22 L47 26 M41 21 L51 20" fill="none" stroke-width="3"/> <circle cx="26" cy="11" r="6"/> <path d="M26 17 L23 30" fill="none" stroke-width="5"/> <path d="M25 21 L42 20" fill="none" stroke-width="3.5"/> <path d="M23 30 L32 32 L31 41" fill="none" stroke-width="4"/>',
        'sport' => '<circle cx="13" cy="48" r="8" fill="none" stroke-width="4"/> <circle cx="51" cy="48" r="8" fill="none" stroke-width="4"/> <path d="M4 30 L20 33 L18 37 L10 36 Z" stroke-width="1"/> <path d="M17 37 L23 32 L36 30 L44 22 L52 24 L56 33 L52 40 L42 42 L26 42 Z" stroke-width="1"/> <path d="M48 36 L51 48" fill="none" stroke-width="3"/> <circle cx="38" cy="15" r="6"/> <path d="M35 19 L22 28" fill="none" stroke-width="5"/> <path d="M33 21 L46 24" fill="none" stroke-width="3.5"/> <path d="M22 28 L30 33 L27 41" fill="none" stroke-width="4"/>',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOnline(): bool
    {
        return $this->status === 'online';
    }

    /** Tebak jenis motor dari merk, mis. "Honda Beat" => matic. */
    public static function tebakJenis(?string $merk): string
    {
        $merk = ' '.strtolower((string) $merk).' ';
        // Cek matic dulu untuk kata pendek yg bisa bentrok (mis. "grand filano")
        foreach (['matic', 'sport', 'bebek'] as $jenis) {
            foreach (self::KATA_KUNCI[$jenis] as $kata) {
                if (str_contains($merk, $kata)) {
                    return $jenis;
                }
            }
        }

        return 'matic'; // paling umum dipakai ojol
    }

    /** SVG motor untuk ditempel di peta / form. */
    public static function svgMotor(?string $jenis, int $ukuran = 30): string
    {
        $isi = self::SVG_MOTOR[$jenis] ?? self::SVG_MOTOR['matic'];

        return '<svg viewBox="0 0 64 64" width="'.$ukuran.'" height="'.$ukuran.'" aria-hidden="true">'
            .'<g fill="#fff" stroke="#fff" stroke-linecap="round" stroke-linejoin="round">'.$isi.'</g></svg>';
    }

    // ---------------- Verifikasi (SIM, STNK, KTP) ----------------

    public function terverifikasi(): bool
    {
        return $this->status_verifikasi === 'disetujui';
    }

    public function menungguVerifikasi(): bool
    {
        return $this->status_verifikasi === 'menunggu';
    }

    /** Driver terverifikasi mengunggah dokumen baru yang belum diperiksa admin. */
    public function menungguPembaruanDokumen(): bool
    {
        return $this->terverifikasi() && $this->dokumen_diperbarui_at !== null;
    }

    public function ditolak(): bool
    {
        return $this->status_verifikasi === 'ditolak';
    }

    /** URL foto dokumen (hanya bisa dibuka pemilik & admin, lihat FotoController). */
    public function urlDokumen(string $kolom): ?string
    {
        $path = $this->{$kolom} ?? null;

        return $path ? route('foto', ['path' => \Illuminate\Support\Str::after($path, 'foto/')]) : null;
    }

    // ---------------- Posisi GPS ----------------

    /** Posisi GPS masih baru (dikirim beberapa menit terakhir)? */
    public function punyaPosisiGps(): bool
    {
        return $this->lat !== null && $this->lng !== null && $this->posisi_at
            && $this->posisi_at->gt(now()->subMinutes((int) config('hayu.posisi_berlaku_menit', 15)));
    }

    /**
     * Posisi driver untuk peta & mencari order terdekat:
     * GPS asli kalau ada, kalau tidak pakai titik pangkalan.
     *
     * @return array{nama: string, lat: float, lng: float, gps: bool}
     */
    public function posisi(): array
    {
        if ($this->punyaPosisiGps()) {
            return ['nama' => 'Posisi kamu', 'lat' => (float) $this->lat, 'lng' => (float) $this->lng, 'gps' => true];
        }

        $pangkalan = config('lokasi.pangkalan');

        return ['nama' => $pangkalan['nama'], 'lat' => (float) $pangkalan['lat'], 'lng' => (float) $pangkalan['lng'], 'gps' => false];
    }

    // ---------------- Wilayah order pilihan driver ----------------

    /** @return array<int, string> nama kecamatan pilihan driver (kosong = semua area layanan) */
    public function wilayahOrder(): array
    {
        return array_values(array_intersect((array) $this->wilayah_order, array_keys(WilayahSubang::daftarKecamatan())));
    }

    /** Driver mau melayani titik ini? */
    public function mauKe(float $lat, float $lng): bool
    {
        $pilihan = $this->wilayahOrder();

        return ! $pilihan || WilayahSubang::diKecamatan($pilihan, $lat, $lng);
    }

    /** Order cocok kalau titik jemput DAN tujuannya di wilayah pilihan driver. */
    public function mauOrder(Order $order): bool
    {
        if (! $this->wilayahOrder() || ! $order->punyaKoordinat()) {
            return true;
        }

        return $this->mauKe((float) $order->jemput_lat, (float) $order->jemput_lng)
            && $this->mauKe((float) $order->tujuan_lat, (float) $order->tujuan_lng);
    }

    public function shopeePayTerhubung(): bool
    {
        return filled($this->shopeepay_hp);
    }

    /** 0858 •••• 0232 */
    public function shopeePaySamar(): string
    {
        $hp = (string) $this->shopeepay_hp;

        return substr($hp, 0, 4).' •••• '.substr($hp, -4);
    }

    public function saldoMenipis(): bool
    {
        return $this->saldo < (int) config('dompet.saldo_menipis', 10000);
    }

    public function labelJenis(): string
    {
        return self::JENIS_MOTOR[$this->jenis_motor] ?? 'Matic';
    }
}
