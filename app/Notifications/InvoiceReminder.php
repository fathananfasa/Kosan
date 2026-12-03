<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Invoice $invoice,
        public readonly int $daysBefore,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat pembayaran kos')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pembayaran invoice '.$this->invoice->order_id.' akan jatuh tempo dalam '.$this->daysBefore.' hari.')
            ->line('Jumlah: Rp '.number_format($this->invoice->amount, 0, ',', '.'))
            ->line('Jatuh tempo: '.$this->invoice->due_date->format('d/m/Y'))
            ->action('Bayar sekarang', route('bookings.show', $this->invoice->booking_id))
            ->line('Silakan selesaikan pembayaran sebelum jatuh tempo.');
    }
}
