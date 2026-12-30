<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah status "diterima": driver sudah menerima order tapi belum berangkat
 * (konfirmasi dulu ke pemesan lewat chat / telepon).
 *
 * Alur: mencari -> diterima -> menuju_jemput -> dalam_perjalanan -> selesai
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('status', ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan', 'selesai', 'dibatalkan'])
                ->default('mencari')
                ->change();
            $table->timestamp('dikonfirmasi_at')->nullable()->after('diterima_at');
            $table->timestamp('berangkat_at')->nullable()->after('dikonfirmasi_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['dikonfirmasi_at', 'berangkat_at']);
            $table->enum('status', ['mencari', 'menuju_jemput', 'dalam_perjalanan', 'selesai', 'dibatalkan'])
                ->default('mencari')
                ->change();
        });
    }
};
