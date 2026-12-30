<?php

namespace App\Support;

use App\Models\Order;

/**
 * Menghitung potongan voucher saat checkout.
 * Daftar voucher dikelola admin (tabel voucher); kalau tabel belum ada pakai config/hayu.php.
 * Potongan didanai Andong’s: pendapatan driver tetap dihitung dari ongkos penuh.
 */
class Voucher
{
    /**
     * @return array{kode: string, diskon: int, judul: string}
     *
     * @throws \InvalidArgumentException dengan pesan yang bisa ditampilkan ke konsumen
     */
    public static function hitung(string $kode, string $layanan, int $ongkos, int $hargaMakanan, bool $makanan = true): array
    {
        $kode = strtoupper(trim($kode));
        $v = self::daftar()[$kode] ?? null;

        if (! $v) {
            throw new \InvalidArgumentException('Punten, kode voucher "'.$kode.'" tidak ditemukan.');
        }
        if (! in_array($layanan, $v['layanan'], true)) {
            throw new \InvalidArgumentException('Voucher '.$kode.' tidak berlaku untuk '.Order::LAYANAN[$layanan]['nama'].'.');
        }

        if (! $makanan && $v['jenis'] === 'makanan') {
            throw new \InvalidArgumentException('Voucher '.$kode.' hanya untuk pembelian makanan.');
        }

        $dasar = $v['jenis'] === 'makanan' ? $hargaMakanan : $ongkos;
        if ($dasar < $v['min']) {
            throw new \InvalidArgumentException('Voucher '.$kode.' butuh minimal '
                .($v['jenis'] === 'makanan' ? 'belanja makanan ' : 'ongkos ').Order::rupiah($v['min']).'.');
        }

        $diskon = $v['persen'] > 0 ? (int) floor($dasar * $v['persen'] / 100) : (int) $v['nominal'];
        $batas = (int) $v['maks'] > 0 ? (int) $v['maks'] : PHP_INT_MAX; // maks 0 = tanpa batas
        $diskon = min($diskon, $batas, $dasar); // tidak lebih dari batas & tidak lebih dari yang dibayar

        return ['kode' => $kode, 'diskon' => $diskon, 'judul' => $v['judul']];
    }

    /** Voucher yang bisa dipakai di toko ini: diskon makanan tidak berlaku di warung, apotek, dan toko lain. */
    public static function untuk(bool $makanan): array
    {
        return array_filter(self::daftar(), fn ($v) => $makanan || $v['jenis'] !== 'makanan');
    }

    /**
     * Voucher yang masih berlaku: kode => [judul, jenis, persen, nominal, maks, min, layanan[]]
     */
    public static function daftar(): array
    {
        try {
            return \App\Models\VoucherPromo::query()->where('aktif', true)->orderBy('kode')->get()
                ->filter(fn ($v) => $v->masihBerlaku())
                ->mapWithKeys(fn ($v) => [$v->kode => $v->keArray()])
                ->all();
        } catch (\Throwable) {
            return (array) config('hayu.voucher', []); // tabel belum dibuat (belum migrate)
        }
    }
}
