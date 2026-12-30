<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Voucher promo yang dikelola admin (tabel voucher). */
class VoucherPromo extends Model
{
    protected $table = 'voucher';

    protected $fillable = ['kode', 'judul', 'jenis', 'persen', 'nominal', 'maks', 'min', 'layanan', 'aktif', 'berlaku_sampai'];

    protected function casts(): array
    {
        return [
            'persen' => 'integer',
            'nominal' => 'integer',
            'maks' => 'integer',
            'min' => 'integer',
            'aktif' => 'boolean',
            'berlaku_sampai' => 'date',
        ];
    }

    /** @return string[] */
    public function daftarLayanan(): array
    {
        return array_values(array_filter(explode(',', (string) $this->layanan)));
    }

    public function masihBerlaku(): bool
    {
        return $this->aktif && (! $this->berlaku_sampai || $this->berlaku_sampai->endOfDay()->isFuture());
    }

    /** Berapa kali sudah dipakai di order yang tidak dibatalkan. */
    public function jumlahDipakai(): int
    {
        return Order::where('kode_voucher', $this->kode)->where('status', '!=', 'dibatalkan')->count();
    }

    /** Format yang sama dengan config/hayu.php (dipakai App\Support\Voucher & tampilan). */
    public function keArray(): array
    {
        return [
            'judul' => $this->judul, 'jenis' => $this->jenis, 'persen' => $this->persen, 'nominal' => $this->nominal,
            'maks' => $this->maks, 'min' => $this->min, 'layanan' => $this->daftarLayanan(),
        ];
    }
}
