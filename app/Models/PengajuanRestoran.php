<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan dari pemilik usaha (rumah makan, warung, apotek, toko) yang ingin tampil di Beli Dong. */
class PengajuanRestoran extends Model
{
    protected $table = 'pengajuan_restoran';

    protected $fillable = [
        'nama_usaha', 'nama_pemilik', 'whatsapp', 'alamat', 'kecamatan', 'kategori', 'jam_buka',
        'contoh_menu', 'catatan', 'status', 'alasan_tolak', 'restoran_id', 'ditinjau_oleh', 'ditinjau_at',
        'user_id', 'lat', 'lng', 'no_izin',
    ];

    /** Kecamatan di Kabupaten Subang (30 kecamatan). */
    public const KECAMATAN = [
        'Binong', 'Blanakan', 'Ciasem', 'Ciater', 'Cibogo', 'Cijambe', 'Cikaum', 'Cipeundeuy', 'Cipunagara',
        'Cisalak', 'Compreng', 'Dawuan', 'Jalancagak', 'Kalijati', 'Kasomalang', 'Legonkulon', 'Pabuaran',
        'Pagaden', 'Pagaden Barat', 'Pamanukan', 'Patokbeusi', 'Purwadadi', 'Pusakajaya', 'Pusakanagara',
        'Sagalaherang', 'Serangpanjang', 'Subang', 'Sukasari', 'Tambakdahan', 'Tanjungsiang',
    ];

    public const LABEL_STATUS = [
        'baru' => 'Baru',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected function casts(): array
    {
        return ['ditinjau_at' => 'datetime', 'restoran_id' => 'integer', 'user_id' => 'integer', 'lat' => 'float', 'lng' => 'float'];
    }

    public function restoran(): BelongsTo
    {
        return $this->belongsTo(Restoran::class);
    }

    /** Akun pemilik yang mendaftar. */
    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    /** Nomor pengajuan untuk disebut pemilik saat menghubungi admin, mis. RM-0007. */
    public function nomor(): string
    {
        return 'RM-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    /** Nomor WhatsApp format internasional untuk tautan wa.me (08xx -> 628xx). */
    public function whatsappLink(): string
    {
        $angka = preg_replace('/\D/', '', $this->whatsapp);

        return str_starts_with($angka, '0') ? '62'.substr($angka, 1) : $angka;
    }
}
