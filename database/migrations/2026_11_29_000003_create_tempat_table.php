<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tempat populer yang ditambahkan admin (menu Wilayah Layanan).
 * Muncul di daftar pilihan & pencarian alamat konsumen, bersama tempat bawaan di config/lokasi.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tempat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('alamat', 150)->nullable();
            $table->string('kategori', 30)->default('Umum');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tempat');
    }
};
