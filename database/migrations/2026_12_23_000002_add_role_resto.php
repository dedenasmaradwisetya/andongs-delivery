<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Role baru "resto": pemilik rumah makan punya akun sendiri untuk mendaftarkan
 * dan mengelola restorannya di Makan Dong.
 * Cukup jalankan: php artisan migrate   (data lama TIDAK terhapus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'driver', 'konsumen', 'resto'])->default('konsumen')->change();
        });

        Schema::table('restoran', function (Blueprint $table) {
            $table->foreignId('pemilik_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('buka')->default(true); // diatur pemilik; "aktif" tetap wewenang admin
        });

        // Pengajuan sekarang dibuat bersama akun pemilik dan titik peta
        Schema::table('pengajuan_restoran', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('restoran_id')->nullable()->constrained('restoran')->nullOnDelete();
        });

        // Pesanan Makan Dong lama: tautkan ke restorannya lewat "Nama, alamat"
        foreach (DB::table('restoran')->get(['id', 'nama', 'alamat']) as $r) {
            DB::table('orders')->where('layanan', 'food')
                ->where('alamat_jemput', $r->alamat ? $r->nama.', '.$r->alamat : $r->nama)
                ->update(['restoran_id' => $r->id]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('restoran_id'));
        Schema::table('pengajuan_restoran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['lat', 'lng']);
        });
        Schema::table('restoran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pemilik_id');
            $table->dropColumn('buka');
        });
        DB::table('users')->where('role', 'resto')->delete();
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'driver', 'konsumen'])->default('konsumen')->change();
        });
    }
};
