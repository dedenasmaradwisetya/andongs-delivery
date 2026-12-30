<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan untuk aplikasi konsumen:
 * - dari_aplikasi : true = dipesan konsumen lewat aplikasi, false = order contoh/demo
 * - rating, ulasan: penilaian konsumen untuk driver setelah order selesai
 * - dibatalkan_at : waktu konsumen membatalkan pesanan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('dari_aplikasi')->default(false)->after('metode_bayar');
            $table->unsignedTinyInteger('rating')->nullable()->after('selesai_at');
            $table->string('ulasan', 300)->nullable()->after('rating');
            $table->timestamp('dibatalkan_at')->nullable()->after('ulasan');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['dari_aplikasi', 'rating', 'ulasan', 'dibatalkan_at']);
        });
    }
};
