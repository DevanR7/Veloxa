<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AdminResetPasswordNotification extends Notification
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
        $resetUrl = route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email
        ]);

        return (new MailMessage)
            // PERBAIKAN: Subjek Surel Enterprise
            ->subject('Permintaan Reset Password - Portal Admin ERP Trois Dinamika Sentosa')
            ->view('emails.reset-password', [
                'user' => $notifiable,
                'url' => $resetUrl
            ]);
    }
}
