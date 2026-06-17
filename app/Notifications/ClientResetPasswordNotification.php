<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Token reset password.
     *
     * @var string
     */
    public $token;

    /**
     * Buat instance notifikasi baru.
     *
     * @param string $token
     * @return void
     */
    public function __construct($token)
    {
        $this->token = $token;
    }

    /**
     * Dapatkan saluran notifikasi.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Dapatkan representasi email dari notifikasi.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        // 1. Buat URL reset yang benar menggunakan RUTE KLIEN
        $resetUrl = route('client.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        // 2. Ambil waktu kedaluwarsa dari config (default 60 menit)
        $expireMinutes = config('auth.passwords.clients.expire', 60);

        // 3. Rancang tampilan dan isi teks Email khusus Klien
        return (new MailMessage)
            // MEMAKSA PENGIRIM (Sender) secara eksplisit agar 100% aman
            ->from('troisdinamikasentosa@gmail.com', 'Trois Dinamika Sentosa') 
            
            ->subject('Permintaan Reset Password - Portal Klien Trois Dinamika')
            ->greeting('Halo, ' . ($notifiable->client_name ?? 'Mitra Setia Trois Dinamika') . '!')
            ->line('Kami menerima permintaan untuk mengatur ulang (reset) password akun Portal Klien Anda.')
            ->action('Reset Password Sekarang', $resetUrl)
            ->line('Demi keamanan data Anda, tautan reset password ini hanya berlaku selama ' . $expireMinutes . ' menit.')
            ->line('Jika Anda tidak pernah merasa meminta reset password ini, abaikan email ini. Tidak ada tindakan lebih lanjut yang diperlukan dan akun Anda tetap aman bersama kami.')
            ->salutation('Salam Hangat, Tim Layanan Klien Trois Dinamika');
    }

    /**
     * Dapatkan representasi array dari notifikasi.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
