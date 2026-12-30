<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Laporan / keluhan dari konsumen atau driver, ditindaklanjuti admin. */
class Keluhan extends Model
{
    protected $table = 'keluhan';

    protected $fillable = ['user_id', 'order_id', 'kategori', 'isi', 'status', 'tanggapan', 'admin_id', 'ditanggapi_at'];

    /** Kategori yang bisa dipilih pelapor, sesuai perannya. */
    public const KATEGORI = [
        'konsumen' => [
            'Driver tidak datang / lama',
            'Sikap driver kurang sopan',
            'Barang / makanan rusak atau kurang',
            'Barang tertinggal',
            'Tarif / pembayaran tidak sesuai',
            'Aplikasi bermasalah',
            'Lainnya',
        ],
        'driver' => [
            'Pemesan tidak ada di lokasi',
            'Pemesan kurang sopan',
            'Titik jemput / tujuan salah',
            'Saldo / potongan tidak sesuai',
            'Aplikasi bermasalah',
            'Lainnya',
        ],
    ];

    public const STATUS = [
        'baru' => ['label' => 'Baru', 'ikon' => '🆕'],
        'diproses' => ['label' => 'Diproses', 'ikon' => '⏳'],
        'selesai' => ['label' => 'Selesai', 'ikon' => '✅'],
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'order_id' => 'integer',
            'ditanggapi_at' => 'datetime',
        ];
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function labelStatus(): string
    {
        return (self::STATUS[$this->status]['ikon'] ?? '').' '.(self::STATUS[$this->status]['label'] ?? $this->status);
    }
}
