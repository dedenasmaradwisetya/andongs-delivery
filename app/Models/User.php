<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role', 'aktif', 'alasan_nonaktif', 'dinonaktifkan_at', 'no_hp', 'foto', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'dinonaktifkan_at' => 'datetime',
        ];
    }

    /** Email "lupa kata sandi" berbahasa Indonesia. */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new \App\Notifications\ResetSandi($token));
    }

    // ---------- Relasi ----------

    /** Data kendaraan & status on bid (khusus role driver). */
    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    /** Restoran milik user ini (khusus role resto), ada setelah disetujui admin. */
    public function restoran(): HasOne
    {
        return $this->hasOne(Restoran::class, 'pemilik_id');
    }

    /** Pengajuan restoran terakhir dari user ini (khusus role resto). */
    public function pengajuanRestoran(): HasOne
    {
        return $this->hasOne(PengajuanRestoran::class)->latestOfMany();
    }

    /** Order yang dikerjakan user ini sebagai driver. */
    public function orderSebagaiDriver(): HasMany
    {
        return $this->hasMany(Order::class, 'driver_id');
    }

    /** Order yang dibuat user ini sebagai konsumen. */
    public function orderSebagaiKonsumen(): HasMany
    {
        return $this->hasMany(Order::class, 'konsumen_id');
    }

    // ---------- Foto profil ----------

    /** URL foto profil, atau null kalau belum ada. */
    public function rekening(): HasMany
    {
        return $this->hasMany(RekeningDriver::class)->orderByDesc('utama')->orderBy('id');
    }

    public function transaksiSaldo(): HasMany
    {
        return $this->hasMany(TransaksiSaldo::class);
    }

    public function urlFoto(): ?string
    {
        return $this->foto ? route('foto', ['path' => \Illuminate\Support\Str::after($this->foto, 'foto/')]) : null;
    }

    /** Inisial nama untuk pengganti foto, contoh: "Rina Marlina" -> "RM" */
    public function inisial(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }

    /** Rata-rata bintang dari konsumen (khusus driver), null kalau belum ada. */
    public function ratingDriver(): ?float
    {
        $rata = $this->orderSebagaiDriver()->whereNotNull('rating')->avg('rating');

        return $rata ? round((float) $rata, 1) : null;
    }

    /** Laporan / keluhan yang dibuat user ini. */
    public function keluhan(): HasMany
    {
        return $this->hasMany(Keluhan::class);
    }

    /** Akun aktif? (akun yang dinonaktifkan admin tidak bisa login) */
    public function isAktif(): bool
    {
        return $this->aktif !== false;
    }

    // ---------- Pengecekan role ----------

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function isKonsumen(): bool
    {
        return $this->role === 'konsumen';
    }

    public function isResto(): bool
    {
        return $this->role === 'resto';
    }

    /** Halaman utama sesuai role setelah login. */
    public function halamanUtama(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'driver' => route('driver.dashboard'),
            'resto' => route('resto.dashboard'),
            default => route('konsumen.dashboard'),
        };
    }
}
