<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran QRIS (MODE SIMULASI): pemesan scan kode QR dulu,
 * pesanan baru dicarikan driver setelah dibayar (dibayar_at terisi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('metode_bayar', ['tunai', 'shopeepay', 'qris'])->default('tunai')->change();
            $table->timestamp('dibayar_at')->nullable()->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('dibayar_at');
        });
        // Pesanan QRIS lama dianggap ShopeePay (sama-sama non-tunai) sebelum enum dikembalikan
        \Illuminate\Support\Facades\DB::table('orders')->where('metode_bayar', 'qris')->update(['metode_bayar' => 'shopeepay']);
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('metode_bayar', ['tunai', 'shopeepay'])->default('tunai')->change();
        });
    }
};
