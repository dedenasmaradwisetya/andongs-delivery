<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email ke mitra usaha: pendaftaran disetujui, atau ditolak beserta alasannya. */
class RestoDitinjau extends Notification
{
    public function __construct(public string $namaResto, public ?string $alasanTolak = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $surat = (new MailMessage)->greeting('Sampurasun, '.$notifiable->name.'!')->salutation('Hatur nuhun, Tim Andong’s Delivery');

        if ($this->alasanTolak !== null) {
            return $surat->subject('Pendaftaran '.$this->namaResto.' belum disetujui')
                ->line('Mohon maaf, pendaftaran '.$this->namaResto.' di Beli Dong belum bisa disetujui.')
                ->line('Alasan dari admin: '.$this->alasanTolak)
                ->action('Daftar ulang', route('info.daftar-resto'));
        }

        return $surat->subject($this->namaResto.' disetujui di Beli Dong')
            ->line($this->namaResto.' sudah disetujui admin. Masuk ke akunmu lalu isi menu atau produk beserta harganya supaya tampil di aplikasi.')
            ->action('Masuk Mitra Usaha', route('login', ['peran' => 'resto']));
    }
}
