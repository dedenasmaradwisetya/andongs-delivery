<?php

namespace App\Support;

use App\Models\Driver;
use App\Models\Order;
use App\Models\RekeningDriver;
use App\Models\TransaksiSaldo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Semua perubahan saldo driver lewat class ini, supaya saldo
 * dan riwayat transaksi selalu cocok.
 *
 * MODE DEMO: saldo disimpan di database aplikasi sebagai tiruan saldo
 * ShopeePay. Belum ada uang sungguhan yang berpindah.
 */
class Dompet
{
    /**
     * Ubah saldo + catat transaksi (aman dari klik dobel / bentrok).
     *
     * @throws RuntimeException kalau saldo tidak cukup
     */
    public static function mutasi(int $userId, string $jenis, int $jumlah, string $keterangan, array $tambahan = [], ?Carbon $waktu = null): TransaksiSaldo
    {
        return DB::transaction(function () use ($userId, $jenis, $jumlah, $keterangan, $tambahan, $waktu) {
            // Kunci baris driver supaya 2 transaksi tidak mengubah saldo bersamaan
            $driver = Driver::where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $saldoBaru = $driver->saldo + $jumlah;
            if ($jumlah < 0 && $saldoBaru < 0) {
                throw new RuntimeException('Saldo tidak cukup.');
            }

            $driver->saldo = $saldoBaru;
            $driver->save();

            $transaksi = new TransaksiSaldo(array_merge($tambahan, [
                'user_id' => $userId,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'saldo_akhir' => $saldoBaru,
                'keterangan' => $keterangan,
            ]));
            if ($waktu) {
                $transaksi->created_at = $waktu;
                $transaksi->updated_at = $waktu;
            }
            $transaksi->save();

            return $transaksi;
        });
    }

    /**
     * Dipanggil saat order selesai.
     * - Tunai     : driver menerima uang tunai dari pemesan, potongan aplikasi diambil dari saldo.
     * - ShopeePay : pemesan sudah bayar di aplikasi, bagian driver masuk ke saldo
     *               (Hayu Food: termasuk uang talangan makanan).
     */
    public static function prosesOrderSelesai(Order $order, ?Carbon $waktu = null): ?TransaksiSaldo
    {
        // Jangan diproses 2 kali
        if (TransaksiSaldo::where('order_id', $order->id)->whereIn('jenis', ['potongan', 'pendapatan'])->exists()) {
            return null;
        }

        if ($order->isTunai()) {
            return DB::transaction(function () use ($order, $waktu) {
                // Pemesan bayar tunai lebih sedikit karena voucher. Voucher didanai Hayu,
                // jadi kekurangannya diganti ke saldo driver (dicatat lebih dulu).
                if ($order->pakaiVoucher()) {
                    self::mutasi(
                        $order->driver_id,
                        'pendapatan',
                        (int) $order->diskon_voucher,
                        'Ganti voucher '.$order->kode_voucher.' dari Hayu (order '.$order->kode.')',
                        ['order_id' => $order->id],
                        $waktu,
                    );
                }

                return self::mutasi(
                    $order->driver_id,
                    'potongan',
                    -$order->potonganAplikasi(),
                    'Potongan 20% order tunai '.$order->kode.' ('.$order->namaLayanan().')',
                    ['order_id' => $order->id],
                    $waktu,
                );
            });
        }

        $keterangan = 'Pendapatan order '.$order->kode.' ('.$order->namaLayanan().')';
        if ($order->harga_makanan > 0) {
            $keterangan .= ' + talangan makanan';
        }

        return self::mutasi(
            $order->driver_id,
            'pendapatan',
            $order->masukKeSaldo(),
            $keterangan,
            ['order_id' => $order->id],
            $waktu,
        );
    }

    /**
     * Tip dari pemesan: 100% masuk saldo driver (tanpa potongan 20%).
     * Dicatat sebagai pendapatan; kolom jenis di database hanya mengenal isi / potongan / pendapatan / tarik.
     */
    public static function tip(Order $order, int $nominal): TransaksiSaldo
    {
        return self::mutasi(
            $order->driver_id,
            'pendapatan',
            $nominal,
            'Tip dari pemesan (order '.$order->kode.')',
        );
    }

    /** Isi saldo dari ShopeePay (simulasi). */
    public static function isi(int $userId, int $jumlah, ?Carbon $waktu = null): TransaksiSaldo
    {
        return self::mutasi($userId, 'isi', $jumlah, 'Isi saldo dari ShopeePay', [], $waktu);
    }

    /** Tarik saldo ke rekening driver. Saldo berkurang sebesar nominal + biaya admin. */
    public static function tarik(RekeningDriver $rekening, int $nominal, ?Carbon $waktu = null): TransaksiSaldo
    {
        $biaya = $rekening->biayaTarik();

        return self::mutasi(
            $rekening->user_id,
            'tarik',
            -($nominal + $biaya),
            'Tarik '.Order::rupiah($nominal).' ke '.$rekening->label().' a.n. '.$rekening->atas_nama,
            ['rekening_id' => $rekening->id, 'biaya' => $biaya],
            $waktu,
        );
    }
}
