<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekeningDriver extends Model
{
    protected $table = 'rekening_driver';

    protected $fillable = ['user_id', 'jenis', 'penyedia', 'nomor', 'atas_nama', 'utama'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'utama' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nomor disamarkan: •••• 7890 */
    public function nomorSamar(): string
    {
        return '•••• '.substr($this->nomor, -4);
    }

    /** Contoh: "SeaBank •••• 7890" */
    public function label(): string
    {
        return $this->penyedia.' '.$this->nomorSamar();
    }

    public function biayaTarik(): int
    {
        return (int) config('dompet.biaya_tarik.'.$this->jenis, 0);
    }

    public function isEwallet(): bool
    {
        return $this->jenis === 'ewallet';
    }
}
