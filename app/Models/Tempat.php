<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tempat populer yang ditambahkan admin. */
class Tempat extends Model
{
    protected $table = 'tempat';

    protected $fillable = ['nama', 'alamat', 'kategori', 'lat', 'lng', 'dibuat_oleh'];

    public const KATEGORI = ['Umum', 'Sekolah / Kampus', 'Kantor / Pemerintahan', 'Pasar / Belanja', 'Kesehatan', 'Tempat Ibadah', 'Wisata', 'Terminal / Stasiun'];

    protected function casts(): array
    {
        return ['lat' => 'float', 'lng' => 'float'];
    }

    /** Nama lengkap seperti format config/lokasi.php: "Nama, alamat" */
    public function namaLengkap(): string
    {
        return $this->alamat ? $this->nama.', '.$this->alamat : $this->nama;
    }
}
