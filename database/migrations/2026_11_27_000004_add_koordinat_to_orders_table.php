<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koordinat titik jemput & tujuan, untuk peta navigasi driver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('jemput_lat', 10, 7)->nullable()->after('alamat_jemput');
            $table->decimal('jemput_lng', 10, 7)->nullable()->after('jemput_lat');
            $table->decimal('tujuan_lat', 10, 7)->nullable()->after('alamat_tujuan');
            $table->decimal('tujuan_lng', 10, 7)->nullable()->after('tujuan_lat');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['jemput_lat', 'jemput_lng', 'tujuan_lat', 'tujuan_lng']);
        });
    }
};
