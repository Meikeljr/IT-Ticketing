<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitation extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $url = route('invitation.show', [
            'user' => $notifiable->getKey(),
            'token' => $this->token,
        ]);

        return (new MailMessage)
            ->subject('Undangan Akun Internal IT Ticketing')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Akun Anda pada aplikasi Internal IT Ticketing sudah dibuat.')
            ->line('Klik tombol di bawah untuk mengatur password akun Anda.')
            ->action('Atur Password', $url)
            ->line('Tautan ini berlaku selama 7 hari dan hanya dapat dipakai satu kali.')
            ->line('Jika Anda tidak merasa membutuhkan akun ini, abaikan email ini.');
    }
}
