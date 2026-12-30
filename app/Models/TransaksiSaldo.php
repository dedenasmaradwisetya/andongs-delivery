<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiSaldo extends Model
{
    protected $table = 'transaksi_saldo';

    protected $fillable = [
        'user_id', 'jenis', 'jumlah', 'biaya', 'saldo_akhir', 'keterangan', 'order_id', 'rekening_id', 'status',
    ];

    public const JENIS = [
        'isi' => ['label' => 'Isi saldo', 'ikon' => '⬇️'],
        'pendapatan' => ['label' => 'Pendapatan order', 'ikon' => '💰'],
        'potongan' => ['label' => 'Potongan biaya layanan', 'ikon' => '✂️'],
        'tarik' => ['label' => 'Tarik saldo', 'ikon' => '🏦'],
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'jumlah' => 'integer',
            'biaya' => 'integer',
            'saldo_akhir' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function rekening(): BelongsTo
    {
        return $this->belongsTo(RekeningDriver::class, 'rekening_id');
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis]['label'] ?? $this->jenis;
    }

    public function ikon(): string
    {
        return self::JENIS[$this->jenis]['ikon'] ?? '•';
    }

    public function masuk(): bool
    {
        return $this->jumlah > 0;
    }

    /** +Rp12.000 / -Rp2.400 */
    public function jumlahBertanda(): string
    {
        return ($this->masuk() ? '+' : '-').Order::rupiah(abs($this->jumlah));
    }
}
