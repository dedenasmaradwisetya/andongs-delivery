<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Posisi GPS driver (dikirim dari browser HP / laptop).
 * - Verifikasi driver: foto SIM, STNK, KTP + persetujuan admin.
 *
 * Cukup jalankan: php artisan migrate   (data lama TIDAK terhapus)
 * Driver yang sudah ada otomatis dianggap "disetujui".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable()->after('shopeepay_hp');
            $table->decimal('lng', 10, 7)->nullable()->after('lat');
            $table->timestamp('posisi_at')->nullable()->after('lng');

            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])
                ->default('disetujui')->after('posisi_at');
            $table->string('catatan_verifikasi', 300)->nullable()->after('status_verifikasi');
            $table->timestamp('diverifikasi_at')->nullable()->after('catatan_verifikasi');
            $table->string('foto_sim')->nullable()->after('diverifikasi_at');
            $table->string('foto_stnk')->nullable()->after('foto_sim');
            $table->string('foto_ktp')->nullable()->after('foto_stnk');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn([
                'lat', 'lng', 'posisi_at',
                'status_verifikasi', 'catatan_verifikasi', 'diverifikasi_at',
                'foto_sim', 'foto_stnk', 'foto_ktp',
            ]);
        });
    }
};
