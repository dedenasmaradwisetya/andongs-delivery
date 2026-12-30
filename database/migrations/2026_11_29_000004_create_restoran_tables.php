<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restoran Hayu Food yang ditambahkan admin, beserta menu & harganya.
 * Tampil di aplikasi konsumen bersama restoran bawaan di config/lokasi.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restoran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('alamat', 150)->nullable();
            $table->string('kategori', 40)->default('Aneka makanan');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('jam_buka', 30)->nullable();     // contoh: 08.00 - 21.00
            $table->boolean('aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('menu_restoran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restoran_id')->constrained('restoran')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->unsignedInteger('harga');                 // harga jual (setelah promo resto)
            $table->unsignedInteger('harga_coret')->nullable(); // harga normal sebelum promo (dicoret)
            $table->boolean('tersedia')->default(true);
            $table->timestamps();

            $table->unique(['restoran_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_restoran');
        Schema::dropIfExists('restoran');
    }
};
