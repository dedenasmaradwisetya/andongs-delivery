<?php

namespace App\Http\Controllers;

use App\Support\WilayahSubang;

class WilayahController extends Controller
{
    /**
     * Batas area layanan untuk semua peta, dalam bentuk JavaScript.
     * BATAS_SUBANG = area yang berlaku sekarang (kabupaten atau kecamatan pilihan admin),
     * BATAS_KABUPATEN = batas Kabupaten Subang penuh.
     */
    public function batas()
    {
        $js = 'window.BATAS_SUBANG = '.json_encode(WilayahSubang::titikAktif()).";\n"
            .'window.BATAS_KABUPATEN = '.json_encode(WilayahSubang::kabupaten()).";\n"
            .'window.WILAYAH_KUSTOM = '.(WilayahSubang::adaAreaKhusus() ? 'true' : 'false').";\n"
            .'window.NAMA_WILAYAH = '.json_encode(WilayahSubang::nama(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).";\n";

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
