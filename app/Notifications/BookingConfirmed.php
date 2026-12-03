<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification implements ShouldQueue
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
            ->subject('Booking kos berhasil dibuat')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Booking kamar '.$this->booking->room->name.' berhasil dibuat.')
            ->line('Silakan lanjutkan pembayaran melalui halaman booking.')
            ->action('Lihat booking', route('bookings.show', $this->booking));
    }
}
