<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wilayah order pilihan driver: daftar nama kecamatan, mis. ["Subang","Pagaden"].
 * null = semua area layanan.
 * Cukup jalankan: php artisan migrate   (data lama TIDAK terhapus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->json('wilayah_order')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn('wilayah_order');
        });
    }
};
