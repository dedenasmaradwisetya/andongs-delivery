<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel pesanan untuk 3 layanan:
 * - ride : jemput penumpang
 * - food : pesan makanan
 * - send : antar barang
 *
 * Alur status: mencari -> menuju_jemput -> dalam_perjalanan -> selesai
 * (atau dibatalkan)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('konsumen_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('layanan', ['ride', 'food', 'send']);

            // ride: lokasi penumpang | food: alamat restoran | send: alamat pengirim
            $table->string('alamat_jemput');
            $table->string('alamat_tujuan');

            // food: daftar pesanan makanan | send: keterangan barang | ride: catatan
            $table->text('detail')->nullable();
            $table->string('nama_penerima', 100)->nullable(); // untuk antar barang
            $table->string('hp_penerima', 20)->nullable();

            $table->decimal('jarak_km', 5, 1);
            $table->unsignedInteger('ongkos');            // ongkos kirim / tarif perjalanan
            $table->unsignedInteger('harga_makanan')->default(0); // hanya untuk food

            $table->enum('status', ['mencari', 'menuju_jemput', 'dalam_perjalanan', 'selesai', 'dibatalkan'])
                ->default('mencari');
            $table->timestamp('diterima_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
