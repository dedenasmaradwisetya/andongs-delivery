<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Driver yang sudah terverifikasi bisa memperbarui dokumen (mis. SIM / STNK diperpanjang).
 * dokumen_diperbarui_at terisi = ada dokumen baru yang menunggu diperiksa admin
 * (driver tetap bisa On Bid selama diperiksa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->timestamp('dokumen_diperbarui_at')->nullable()->after('diverifikasi_at');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn('dokumen_diperbarui_at');
        });
    }
};
