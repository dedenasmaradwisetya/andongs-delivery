<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voucher potongan saat checkout.
 * Cukup jalankan: php artisan migrate   (data lama TIDAK terhapus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('kode_voucher', 20)->nullable()->after('harga_makanan');
            $table->unsignedInteger('diskon_voucher')->default(0)->after('kode_voucher');
            $table->unsignedInteger('hemat_promo')->default(0)->after('diskon_voucher'); // selisih harga coret menu
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['kode_voucher', 'diskon_voucher', 'hemat_promo']);
        });
    }
};
