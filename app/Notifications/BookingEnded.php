<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingEnded extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Masa sewa telah berakhir')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Masa sewa kamar '.$this->booking->room->name.' telah berakhir.')
            ->action('Lihat booking', route('bookings.show', $this->booking))
            ->line('Terima kasih telah menggunakan layanan kami.');
    }
}
