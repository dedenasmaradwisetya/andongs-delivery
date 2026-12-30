<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mitra usaha di Beli Dong: rumah makan, warung kelontong, apotek, dan toko lain.
 * Nama tabel tetap "restoran" karena fitur ini berawal dari rumah makan.
 */
class Restoran extends Model
{
    protected $table = 'restoran';

    protected $fillable = ['nama', 'alamat', 'kategori', 'lat', 'lng', 'jam_buka', 'sumber', 'aktif', 'buka', 'pemilik_id', 'dibuat_oleh'];

    public const KATEGORI = ['Aneka makanan', 'Ayam & bebek', 'Bakso & mie', 'Nasi & lauk', 'Sunda', 'Seafood', 'Cepat saji', 'Kopi & minuman', 'Kue & jajanan', 'Martabak & roti',
        'Warung kelontong', 'Sayur & buah', 'Apotek', 'Toko lainnya'];

    /** Kategori di luar makanan => jenis usaha. Kategori lain dianggap makanan. */
    private const JENIS_KATEGORI = ['Warung kelontong' => 'warung', 'Sayur & buah' => 'warung', 'Apotek' => 'apotek', 'Toko lainnya' => 'toko'];

    /** Sebutan per jenis usaha. item = isi daftarnya, tempat = sebutan tokonya, barang = yang dibeli pelanggan. */
    public const JENIS = [
        'makan' => ['nama' => 'Makanan', 'ikon' => '🍜', 'item' => 'menu', 'tempat' => 'restoran', 'barang' => 'makanan', 'contoh' => 'Nasi Timbel Komplit', 'catatan' => 'sambal dipisah, tanpa bawang'],
        'warung' => ['nama' => 'Warung & sembako', 'ikon' => '🛒', 'item' => 'produk', 'tempat' => 'warung', 'barang' => 'belanjaan', 'contoh' => 'Beras 5 kg', 'catatan' => 'kalau merek ini habis, ganti yang serupa'],
        'apotek' => ['nama' => 'Apotek', 'ikon' => '💊', 'item' => 'produk', 'tempat' => 'apotek', 'barang' => 'belanjaan', 'contoh' => 'Plester luka isi 10', 'catatan' => 'tolong sertakan struk'],
        'toko' => ['nama' => 'Toko lain', 'ikon' => '🏪', 'item' => 'produk', 'tempat' => 'toko', 'barang' => 'belanjaan', 'contoh' => 'Buku tulis isi 10', 'catatan' => 'warna biru kalau ada'],
    ];

    public static function jenisDari(?string $kategori): string
    {
        return self::JENIS_KATEGORI[$kategori] ?? 'makan';
    }

    /** Sebutan untuk usaha ini, mis. $r->sebutan('item') => "produk". */
    public function sebutan(string $kunci): string
    {
        return self::JENIS[self::jenisDari($this->kategori)][$kunci];
    }

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float', 'aktif' => 'boolean', 'buka' => 'boolean', 'pemilik_id' => 'integer'];
    }

    public function menu(): HasMany
    {
        return $this->hasMany(MenuRestoran::class)->orderBy('id'); // urutan sesuai ditambahkan
    }

    /** Akun pemilik (role resto). Kosong untuk restoran yang dikelola admin. */
    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemilik_id');
    }

    /** Pesanan Beli Dong untuk restoran ini. */
    public function pesanan(): HasMany
    {
        return $this->hasMany(Order::class, 'restoran_id');
    }

    /** "Nama, alamat" seperti format config/lokasi.php */
    public function namaLengkap(): string
    {
        return $this->alamat ? $this->nama.', '.$this->alamat : $this->nama;
    }

    /** Berapa pesanan Hayu Food dari restoran ini. */
    public function jumlahPesanan(): int
    {
        return Order::where('layanan', 'food')->where('alamat_jemput', $this->namaLengkap())->count();
    }
}
