<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan pembatalan order oleh driver beserta alasannya.
 * Setelah dibatalkan, order dikembalikan ke status "mencari"
 * supaya bisa diambil driver lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembatalan_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->string('alasan', 100);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembatalan_order');
    }
};
