<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tip dari pemesan untuk driver setelah pesanan selesai (100% untuk driver, tanpa potongan).
 * Cukup jalankan: php artisan migrate   (data lama TIDAK terhapus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('tip')->default(0)->after('hemat_promo');
            $table->timestamp('tip_at')->nullable()->after('tip');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['tip', 'tip_at']);
        });
    }
};
