<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPoverenikPassword extends Notification
{
    use Queueable;

    public function __construct(public string $token, public string $username) {}

    public function via($notifiable) { return ['mail']; }

    public function toMail($notifiable)
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ], false));

        return (new MailMessage)
            ->subject('Postavite lozinku za pristup')
            ->greeting('Poštovani,')
            ->line('Vaše korisničko ime: **' . $this->username . '**')
            ->action('Postavi lozinku', $url)
            ->line('Ako niste očekivali ovu poruku, slobodno je ignorišite.');
    }
}
