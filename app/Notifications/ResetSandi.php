<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email berisi tautan untuk membuat kata sandi baru (lupa kata sandi). */
class ResetSandi extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $menit = config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi Andong’s Delivery')
            ->greeting('Sampurasun, '.$notifiable->name.'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Andong’s Delivery kamu.')
            ->action('Buat kata sandi baru', route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line("Tautan ini berlaku {$menit} menit.")
            ->line('Kalau kamu tidak merasa meminta, abaikan saja email ini. Kata sandimu tidak berubah.')
            ->salutation('Hatur nuhun, Tim Andong’s Delivery');
    }
}
