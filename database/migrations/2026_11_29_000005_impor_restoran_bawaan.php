<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Restoran bawaan (config/lokasi.php) dipindah ke database supaya bisa diedit admin
 * (nama, lokasi, menu, harga, tutup sementara). Urutan & nama tetap sama, jadi riwayat pesanan tidak berubah.
 * Aman dijalankan dengan `php artisan migrate`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restoran', function (Blueprint $table) {
            $table->string('sumber', 120)->nullable()->after('jam_buka'); // dari mana harga diambil
        });

        $sekarang = now();
        foreach ((array) config('lokasi.restoran', []) as $r) {
            // "Nama, alamat" dipisah di koma pertama
            $nama = str_contains($r['nama'], ', ') ? Str::before($r['nama'], ', ') : $r['nama'];
            $alamat = str_contains($r['nama'], ', ') ? Str::after($r['nama'], ', ') : null;

            if (DB::table('restoran')->where('nama', $nama)->where('alamat', $alamat)->exists()) {
                continue; // sudah pernah diimpor
            }

            $id = DB::table('restoran')->insertGetId([
                'nama' => $nama, 'alamat' => $alamat, 'kategori' => $this->kategori($nama),
                'lat' => $r['lat'], 'lng' => $r['lng'], 'sumber' => $r['sumber'] ?? 'Harga perkiraan',
                'aktif' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ]);

            foreach ($r['menu'] as $menu => $harga) {
                $coret = $r['harga_coret'][$menu] ?? null;
                DB::table('menu_restoran')->insert([
                    'restoran_id' => $id, 'nama' => $menu, 'harga' => $harga,
                    'harga_coret' => $coret && $coret > $harga ? $coret : null,
                    'tersedia' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('restoran', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }

    private function kategori(string $nama): string
    {
        $n = Str::lower($nama);

        return match (true) {
            Str::contains($n, ['kopi', 'coffee', 'chatime', 'mixue', 'teh', 'es ']) => 'Kopi & minuman',
            Str::contains($n, ['kfc', 'mcdonald', 'richeese', 'burger', 'pizza', 'hokben']) => 'Cepat saji',
            Str::contains($n, ['mie', 'bakso', 'gacoan', 'mi ']) => 'Bakso & mie',
            Str::contains($n, ['ayam', 'bebek', 'geprek']) => 'Ayam & bebek',
            Str::contains($n, ['sunda', 'liwet', 'sate maranggi', 'pecak']) => 'Sunda',
            Str::contains($n, ['martabak', 'roti']) => 'Martabak & roti',
            default => 'Aneka makanan',
        };
    }
};
