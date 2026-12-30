<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            // Dipakai untuk memilih ikon motor di peta
            $table->enum('jenis_motor', ['matic', 'bebek', 'sport'])->default('matic')->after('merk_motor');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn('jenis_motor');
        });
    }
};
