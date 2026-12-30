<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DaftarTempat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaKonsumenTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_menampilkan_tujuan_populer_restoran_dan_promo(): void
    {
        $konsumen = User::factory()->create(['role' => 'konsumen']);

        $this->actingAs($konsumen)->get('/konsumen')->assertOk()
            ->assertSee('Tujuan populer di Subang')
            ->assertSee('Lapar atau mau belanja? Beli Dong')
            ->assertSee('driver siap antar sekarang')
            ->assertSee(route('konsumen.pesan', ['layanan' => 'ride', 'tujuan' => 0]), false);
    }

    public function test_tujuan_dari_beranda_langsung_terisi_di_form_ride(): void
    {
        $konsumen = User::factory()->create(['role' => 'konsumen']);
        $tempat = DaftarTempat::semua()[0];

        $this->actingAs($konsumen)->get('/konsumen/pesan/ride?tujuan=0')->assertOk()
            ->assertSee('name="tujuan_lat" class="isi-lat" value="'.$tempat['lat'].'"', false);
    }
}
