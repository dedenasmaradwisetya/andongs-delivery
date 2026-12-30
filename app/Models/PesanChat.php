<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanChat extends Model
{
    protected $table = 'pesan_chat';

    protected $fillable = ['order_id', 'pengirim_id', 'isi', 'dibaca_at'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'pengirim_id' => 'integer',
            'dibaca_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }

    /**
     * Samarkan nomor HP di isi chat (08xx / +62 / 62, boleh pakai spasi, titik, strip).
     * Tujuannya supaya pesanan tidak dilanjutkan di luar aplikasi.
     */
    public static function samarkanNomor(string $isi): string
    {
        return preg_replace('/(?<!\d)(?:\+?62|0)(?:[\s.\-]?\d){8,13}(?!\d)/u', '[nomor disamarkan]', $isi);
    }

    /** Data ringkas untuk JavaScript. */
    public function untukJson(int $userId): array
    {
        return [
            'id' => $this->id,
            'isi' => $this->isi,
            'saya' => $this->pengirim_id === $userId,
            'jam' => $this->created_at->format('H:i'),
            'dibaca' => $this->dibaca_at && $this->dibaca_at->isPast(),
        ];
    }
}
