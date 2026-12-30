<?php

namespace App\Support;

/**
 * Sapaan khas Sunda untuk warga Subang.
 */
class Sapaan
{
    /** Wilujeng enjing (pagi) / siang / sonten (sore) / wengi (malam), sesuai jam WIB. */
    public static function waktu(): string
    {
        $jam = now()->hour;

        return match (true) {
            $jam >= 4 && $jam < 11 => 'Wilujeng enjing',
            $jam >= 11 && $jam < 15 => 'Wilujeng siang',
            $jam >= 15 && $jam < 18 => 'Wilujeng sonten',
            default => 'Wilujeng wengi',
        };
    }

    /** Nama depan, contoh: "Deden Asmara Dwi Setya" -> "Deden" */
    public static function namaDepan(?string $nama): string
    {
        return \Illuminate\Support\Str::of((string) $nama)->trim()->before(' ')->toString();
    }
}
