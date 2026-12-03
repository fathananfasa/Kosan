<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pembayaran diterima')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pembayaran invoice '.$this->invoice->order_id.' telah diterima.')
            ->line('Jumlah: Rp '.number_format($this->invoice->amount, 0, ',', '.'))
            ->action('Lihat booking', route('bookings.show', $this->invoice->booking_id));
    }
}
