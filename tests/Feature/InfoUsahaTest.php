<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfoUsahaTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_informasi_usaha_bisa_dibuka_tamu(): void
    {
        $this->get('/tentang')->assertOk()->assertSee('Tentang Andong’s Delivery')->assertSee('Misi')
            ->assertDontSee('Tim pendiri'); // belum ada struktur organisasi resmi
        $this->get('/kontak')->assertOk()->assertSee('0858-6042-0232')->assertSee('dedenasmaradwisetya@gmail.com')
            ->assertSee('https://wa.me/6285860420232', false);
        $this->get('/gabung-mitra')->assertOk()->assertSee('SIM C')->assertSee(route('daftar.driver'), false)
            ->assertSee(route('info.daftar-resto'), false);
        $this->get('/syarat-ketentuan')->assertOk()->assertSee('Rp8.000')->assertSee('Rp2.500');
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('Kebijakan Privasi');
    }

    public function test_beranda_menautkan_halaman_informasi(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(route('info.tentang'), false)
            ->assertSee(route('info.kontak'), false)
            ->assertSee(route('info.mitra'), false);
    }

    public function test_halaman_informasi_tetap_bisa_dibuka_setelah_login(): void
    {
        $konsumen = User::factory()->create(['role' => 'konsumen']);

        $this->actingAs($konsumen)->get('/tentang')->assertOk();
        $this->actingAs($konsumen)->get('/konsumen/profil')->assertOk()->assertSee(route('info.tentang'), false);
    }
}
