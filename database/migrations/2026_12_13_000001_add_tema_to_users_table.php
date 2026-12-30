<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pilihan mode siang / malam disimpan di akun, jadi ikut ke perangkat lain (laptop, HP).
 * null = belum memilih, ikut pengaturan perangkat.
 * Cukup jalankan: php artisan migrate   (data lama TIDAK terhapus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('tema', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tema');
        });
    }
};
