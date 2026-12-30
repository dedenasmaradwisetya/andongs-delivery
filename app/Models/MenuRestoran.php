<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Menu & harga sebuah restoran. */
class MenuRestoran extends Model
{
    protected $table = 'menu_restoran';

    protected $fillable = ['restoran_id', 'nama', 'harga', 'harga_coret', 'tersedia'];

    protected function casts(): array
    {
        return ['restoran_id' => 'integer', 'harga' => 'integer', 'harga_coret' => 'integer', 'tersedia' => 'boolean'];
    }

    public function restoran(): BelongsTo
    {
        return $this->belongsTo(Restoran::class);
    }

    public function diskonPersen(): ?int
    {
        return $this->harga_coret && $this->harga_coret > $this->harga
            ? (int) round(($this->harga_coret - $this->harga) / $this->harga_coret * 100)
            : null;
    }
}
