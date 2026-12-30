<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dompet driver:
 * - Saldo driver = saldo ShopeePay yang terhubung (modal driver).
 * - Order TUNAI      : potongan biaya layanan langsung diambil dari saldo.
 * - Order SHOPEEPAY  : pendapatan driver masuk ke saldo.
 * - Saldo bisa ditarik ke rekening bank / e-wallet yang didaftarkan driver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->bigInteger('saldo')->default(0)->after('status');
            $table->string('shopeepay_hp', 20)->nullable()->after('saldo');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('metode_bayar', ['tunai', 'shopeepay'])->default('tunai')->after('harga_makanan');
        });

        Schema::create('rekening_driver', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('jenis', ['bank', 'ewallet']);
            $table->string('penyedia', 40);      // SeaBank, BCA, DANA, OVO, ...
            $table->string('nomor', 30);         // no. rekening / no. HP e-wallet
            $table->string('atas_nama', 100);
            $table->boolean('utama')->default(false);
            $table->timestamps();
        });

        Schema::create('transaksi_saldo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('jenis', ['isi', 'potongan', 'pendapatan', 'tarik']);
            $table->bigInteger('jumlah');        // + masuk, - keluar (sudah termasuk biaya)
            $table->integer('biaya')->default(0);
            $table->bigInteger('saldo_akhir');
            $table->string('keterangan', 200);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rekening_id')->nullable()->constrained('rekening_driver')->nullOnDelete();
            $table->enum('status', ['berhasil', 'diproses', 'gagal'])->default('berhasil');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_saldo');
        Schema::dropIfExists('rekening_driver');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('metode_bayar');
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['saldo', 'shopeepay_hp']);
        });
    }
};
