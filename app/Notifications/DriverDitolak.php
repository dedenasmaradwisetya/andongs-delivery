<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email pemberitahuan: pendaftaran / dokumen driver ditolak admin, lengkap dengan alasannya. */
class DriverDitolak extends Notification
{
    public function __construct(public string $catatan) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pendaftaran driver Andong’s Delivery belum disetujui')
            ->greeting('Sampurasun, '.$notifiable->name.'!')
            ->line('Mohon maaf, dokumen pendaftaran driver kamu belum bisa disetujui admin.')
            ->line('Alasan dari admin: '.$this->catatan)
            ->line('Kamu bisa mendaftar ulang dengan SIM, STNK, dan KTP yang jelas dan sesuai.')
            ->action('Daftar ulang sebagai driver', route('daftar.driver'))
            ->salutation('Hatur nuhun, Tim Andong’s Delivery');
    }
}
