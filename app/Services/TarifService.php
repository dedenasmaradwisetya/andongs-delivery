<?php
// Andong's Delivery - D1A252000_Deden Asmara Dwi Setya

namespace App\Services;

class TarifService
{
    // Layanan yang mengenal biaya tambah tempat dan belanja
    public const LAYANAN_MULTI_TOKO = ['MAKAN_DONG', 'BELANJA_DONG'];

    /**
     * Semua biaya dihitung otomatis dari aturan Andong's:
     *  ongkir        : Rp11.000 flat di area subkot; di luar area 11.000 s.d. batas km, lebih dari itu +per km
     *  tambah tempat : (tempat - 1) x biaya; lebih dari batas tempat -> ongkir 2x
     *  hujan, malam, overload (per 10 km), pembayaran > batas belanja, tunggu, belanja banyak, toko tutup
     * Bagi hasil Andong's = persen x total jasa (belanjaan tidak ikut).
     *
     * $in : kode, jarak_km, jumlah_toko, luar_area, hujan, luar_jam, overload, estimasi_belanja,
     *       jumlah_item, jenis_toko, tunggu, toko_tutup, transfer_dulu
     * $p  : nilai dari tabel pengaturan (model Pengaturan atau objek sederhana)
     */
    public static function hitung(array $in, object $p): array
    {
        $in += ['jumlah_toko' => 1, 'luar_area' => false, 'hujan' => false, 'luar_jam' => false, 'overload' => false,
            'estimasi_belanja' => 0, 'jumlah_item' => 0, 'jenis_toko' => null, 'tunggu' => false, 'toko_tutup' => 0, 'transfer_dulu' => false];

        $kode = $in['kode'];
        $jarak = round((float) $in['jarak_km'], 1);
        $multi = in_array($kode, self::LAYANAN_MULTI_TOKO, true);
        $toko = max(1, (int) $in['jumlah_toko']);
        $rincian = [];
        $tambah = function (string $nama, int $nominal) use (&$rincian) {
            if ($nominal > 0) {
                $rincian[] = ['nama' => $nama, 'nominal' => $nominal];
            }
        };

        // ongkir
        $ongkir = (int) $p->tarif_dasar;
        if ($in['luar_area']) {
            $kelebihan = max(0, (int) ceil($jarak) - (int) $p->batas_jarak_dasar_km);
            $ongkir += $kelebihan * (int) $p->tarif_tambah_per_km;
        }
        if ($multi && $toko > (int) $p->batas_tempat_ongkir_ganda) {
            $ongkir *= 2;
            $tambah('Ongkir (lebih dari ' . $p->batas_tempat_ongkir_ganda . ' tempat, 2x)', $ongkir);
        } else {
            $tambah($in['luar_area'] ? 'Ongkir luar area subkot' : 'Ongkir area subkot', $ongkir);
        }

        if ($multi) {
            $tambah('Tambah tempat (' . ($toko - 1) . ')', max(0, $toko - 1) * (int) $p->biaya_toko_tambahan);
        }
        if ($in['hujan']) {
            $tambah('Hujan', (int) ($in['luar_area'] ? $p->biaya_hujan_luar : $p->biaya_hujan));
        }
        if ($in['luar_jam']) {
            $tambah('Di luar jam operasional', (int) $p->biaya_luar_jam);
        }

        // pembayaran: belanja besar tanpa transfer dulu; otomatis menggugurkan overload
        $bayarBesar = $multi && !$in['transfer_dulu'] && (int) $in['estimasi_belanja'] > (int) $p->batas_belanja;
        if ($bayarBesar) {
            $tambah('Pembayaran (belanja di atas Rp' . number_format($p->batas_belanja, 0, ',', '.') . ')', (int) $p->biaya_pembayaran);
        } elseif ($in['overload']) {
            $tambah('Overload (' . max(1, (int) ceil($jarak / 10)) . ' x 10 km)', max(1, (int) ceil($jarak / 10)) * (int) $p->biaya_overload);
        }

        if ($kode === 'BELANJA_DONG') {
            $batasItem = $in['jenis_toko'] === 'pasar' ? (int) $p->item_pasar : (int) $p->item_swalayan;
            if ($in['jenis_toko'] && (int) $in['jumlah_item'] >= $batasItem) {
                $tambah('Belanja banyak item', (int) $p->biaya_belanja_banyak);
            }
        }
        if ($in['tunggu']) {
            $tambah('Menunggu lebih dari 45 menit', (int) $p->biaya_tunggu);
        }
        if ((int) $in['toko_tutup'] > 0) {
            $tambah('Toko tutup (' . (int) $in['toko_tutup'] . ')', (int) $in['toko_tutup'] * (int) $p->biaya_toko_tutup);
        }

        $total = array_sum(array_column($rincian, 'nominal'));
        $bagiHasil = (int) round($total * (int) $p->persen_bagi_hasil / 100);

        return [
            'jarak_km' => $jarak,
            'rincian' => $rincian,
            'total_jasa' => $total,
            'bagi_hasil_andong' => $bagiHasil,
            'pendapatan_mitra' => $total - $bagiHasil,
        ];
    }

    // true bila waktu berada di luar jam buka sampai jam tutup (format H:i:s)
    public static function luarJam(\DateTimeInterface $waktu, object $p): bool
    {
        $t = $waktu->format('H:i:s');

        return $t < $p->jam_buka || $t >= $p->jam_tutup;
    }
}
