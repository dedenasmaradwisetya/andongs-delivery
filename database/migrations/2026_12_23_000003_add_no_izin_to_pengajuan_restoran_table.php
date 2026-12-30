<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mitra usaha tidak hanya rumah makan (warung kelontong, apotek, toko lain).
 * Apotek wajib mencantumkan nomor izin untuk diperiksa admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_restoran', function (Blueprint $table) {
            $table->string('no_izin', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_restoran', function (Blueprint $table) {
            $table->dropColumn('no_izin');
        });
    }
};
