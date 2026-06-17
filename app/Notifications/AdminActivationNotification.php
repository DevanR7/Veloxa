<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AdminActivationNotification extends Notification
{
    use Queueable;

    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        // Mengarahkan tautan ke halaman Buat Password Baru yang sudah kita buat
        $activationUrl = route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email
        ]);

        return (new MailMessage)
            ->subject('Undangan Aktivasi Akun Staf - ERP Trois Dinamika Sentosa')
            ->view('emails.activation-user', [
                'user' => $notifiable,
                'url'  => $activationUrl
            ]);
    }
}
