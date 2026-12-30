<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto profil konsumen + foto & keterangan patokan lokasi pada order.
 * File foto disimpan di storage/app/private/foto (tidak bisa dibuka publik).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto')->nullable()->after('no_hp');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('patokan_jemput', 150)->nullable()->after('jemput_lng');
            $table->string('foto_jemput')->nullable()->after('patokan_jemput');
            $table->string('patokan_tujuan', 150)->nullable()->after('tujuan_lng');
            $table->string('foto_tujuan')->nullable()->after('patokan_tujuan');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('foto');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['patokan_jemput', 'foto_jemput', 'patokan_tujuan', 'foto_tujuan']);
        });
    }
};
