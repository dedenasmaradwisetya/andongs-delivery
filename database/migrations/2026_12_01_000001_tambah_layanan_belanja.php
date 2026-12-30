<?php
// D1A252000_Deden Asmara Dwi Setya - layanan keempat: Belanja Dong

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // enum ride/food/send diganti string agar bisa memuat 'belanja'
        Schema::table('orders', function (Blueprint $table) {
            $table->string('layanan', 20)->change();
        });
    }

    public function down(): void
    {
    }
};
