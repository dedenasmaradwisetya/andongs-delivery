<?php

namespace App\Support;

/** Ikon sederhana untuk nama tempat (dipakai di "Tujuan populer" beranda konsumen). */
class IkonTempat
{
    private const KATA = [
        'rsud' => '🏥', 'rumah sakit' => '🏥', ' rs ' => '🏥', 'klinik' => '🏥', 'puskesmas' => '🏥',
        'universitas' => '🎓', 'kampus' => '🎓', 'sma' => '🏫', 'smk' => '🏫', 'smp' => '🏫', 'man ' => '🏫', 'sekolah' => '🏫',
        'pasar' => '🛒', 'yogya' => '🛍️', 'mall' => '🛍️', 'swalayan' => '🛍️',
        'terminal' => '🚌', 'stasiun' => '🚆',
        'masjid' => '🕌', 'alun' => '🌳', 'taman' => '🌳', 'land' => '🎡', 'wisata' => '🎡', 'sirkuit' => '🏁',
        'museum' => '🏛️', 'kantor' => '🏢', 'bupati' => '🏛️', 'pos' => '📮',
    ];

    public static function untuk(string $nama): string
    {
        $n = ' '.strtolower($nama).' ';
        foreach (self::KATA as $kata => $ikon) {
            if (str_contains($n, $kata)) {
                return $ikon;
            }
        }

        return '📍';
    }
}
