<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Email atur ulang kata sandi dalam bahasa Indonesia
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $menit = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Atur ulang kata sandi Lettersgo')
                ->greeting('Halo!')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Lettersgo kamu.')
                ->action('Atur ulang kata sandi', $url)
                ->line("Tautan ini berlaku selama {$menit} menit.")
                ->line('Jika kamu tidak memintanya, abaikan saja email ini.')
                ->salutation('Salam, Lettersgo');
        });
    }
}
