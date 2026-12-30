<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel & kolom untuk aplikasi admin:
 * - users.aktif          : akun bisa dinonaktifkan admin (tidak bisa login), data & riwayat tetap tersimpan
 * - orders.*_admin       : order yang dibatalkan admin (mis. order macet)
 * - keluhan              : laporan / keluhan dari konsumen & driver, ditanggapi admin
 * - pengaturan           : tarif (bisa diubah admin tanpa mengubah kode)
 * - voucher              : daftar voucher (dipindah dari config/hayu.php supaya bisa dikelola admin)
 *
 * Aman dijalankan dengan `php artisan migrate` (data lama tidak terhapus).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('aktif')->default(true)->after('role');
            $table->string('alasan_nonaktif', 200)->nullable()->after('aktif');
            $table->timestamp('dinonaktifkan_at')->nullable()->after('alasan_nonaktif');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('dibatalkan_oleh', 20)->nullable()->after('dibatalkan_at'); // konsumen / driver / admin
            $table->string('catatan_admin', 200)->nullable()->after('dibatalkan_oleh');
        });

        Schema::create('keluhan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // pelapor
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kategori', 40);
            $table->text('isi');
            $table->enum('status', ['baru', 'diproses', 'selesai'])->default('baru');
            $table->text('tanggapan')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditanggapi_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 50)->primary();
            $table->string('nilai', 255);
            $table->timestamps();
        });

        Schema::create('voucher', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('judul', 100);
            $table->enum('jenis', ['makanan', 'ongkos']);
            $table->unsignedTinyInteger('persen')->default(0);
            $table->unsignedInteger('nominal')->default(0);
            $table->unsignedInteger('maks')->default(0);
            $table->unsignedInteger('min')->default(0);
            $table->string('layanan', 50);            // contoh: "ride,food,send"
            $table->boolean('aktif')->default(true);
            $table->date('berlaku_sampai')->nullable();
            $table->timestamps();
        });

        // Isi awal: tarif & voucher yang selama ini dipakai
        $sekarang = now();
        DB::table('pengaturan')->insert([
            ['kunci' => 'tarif_dasar', 'nilai' => '8000', 'created_at' => $sekarang, 'updated_at' => $sekarang],
            ['kunci' => 'tarif_km_dasar', 'nilai' => '2', 'created_at' => $sekarang, 'updated_at' => $sekarang],
            ['kunci' => 'tarif_per_km', 'nilai' => '2500', 'created_at' => $sekarang, 'updated_at' => $sekarang],
        ]);

        foreach ((array) config('hayu.voucher', []) as $kode => $v) {
            DB::table('voucher')->insert([
                'kode' => $kode, 'judul' => $v['judul'], 'jenis' => $v['jenis'],
                'persen' => $v['persen'], 'nominal' => $v['nominal'], 'maks' => $v['maks'], 'min' => $v['min'],
                'layanan' => implode(',', $v['layanan']), 'aktif' => true,
                'created_at' => $sekarang, 'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('keluhan');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['dibatalkan_oleh', 'catatan_admin']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['aktif', 'alasan_nonaktif', 'dinonaktifkan_at']);
        });
    }
};
