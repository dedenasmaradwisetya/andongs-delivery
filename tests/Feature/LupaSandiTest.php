<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class LupaSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_menautkan_lupa_kata_sandi(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('password.request'), false);
        $this->get('/lupa-sandi')->assertOk()->assertSee('Lupa kata sandi?');
    }

    public function test_tautan_reset_dikirim_ke_email_terdaftar(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'konsumen', 'email' => 'rina@contoh.test']);

        $this->post('/lupa-sandi', ['email' => 'rina@contoh.test'])->assertSessionHas('sukses');

        Notification::assertSentTo($user, ResetSandi::class);
    }

    public function test_email_tidak_terdaftar_dapat_pesan_yang_sama(): void
    {
        Notification::fake();

        $this->post('/lupa-sandi', ['email' => 'tidakada@contoh.test'])->assertSessionHas('sukses');

        Notification::assertNothingSent();
    }

    public function test_kata_sandi_baru_tersimpan_dengan_token_yang_sah(): void
    {
        $user = User::factory()->create(['role' => 'driver', 'email' => 'asep@contoh.test']);
        $token = Password::createToken($user);

        $this->get('/reset-sandi/'.$token.'?email=asep@contoh.test')->assertOk()->assertSee('Buat kata sandi baru');

        $this->post('/reset-sandi', [
            'token' => $token, 'email' => 'asep@contoh.test',
            'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('login', ['peran' => 'driver']));

        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
    }

    public function test_token_salah_ditolak(): void
    {
        $user = User::factory()->create(['email' => 'siti@contoh.test']);

        $this->post('/reset-sandi', [
            'token' => 'token-palsu', 'email' => 'siti@contoh.test',
            'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('sandibaru123', $user->fresh()->password));
    }
}
