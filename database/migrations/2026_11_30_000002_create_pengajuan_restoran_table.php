<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan rumah makan: pemilik warung / rumah makan mengisi formulir
 * "Daftarkan Rumah Makan", lalu admin memeriksa dan menyetujui / menolak.
 * Kalau disetujui, admin memasukkan restoran & menunya ke Hayu Food.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_restoran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_usaha', 100);
            $table->string('nama_pemilik', 100);
            $table->string('whatsapp', 20);
            $table->string('alamat', 200);
            $table->string('kecamatan', 50);
            $table->string('kategori', 40);
            $table->string('jam_buka', 30)->nullable();
            $table->text('contoh_menu');                      // menu andalan + harga, satu per baris
            $table->string('catatan', 300)->nullable();
            $table->enum('status', ['baru', 'disetujui', 'ditolak'])->default('baru');
            $table->string('alasan_tolak', 200)->nullable();
            $table->foreignId('restoran_id')->nullable()->constrained('restoran')->nullOnDelete();
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditinjau_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_restoran');
    }
};
