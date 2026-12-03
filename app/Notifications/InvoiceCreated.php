<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceCreated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Invoice $invoice) {}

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
            ->subject('Invoice baru untuk sewa kamar Anda')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Invoice '.$this->invoice->order_id.' telah dibuat.')
            ->line('Jumlah: Rp '.number_format($this->invoice->amount, 0, ',', '.'))
            ->line(
                'Periode: '.$this->invoice->period_start->format('d/m/Y')
                .' - '.$this->invoice->period_end->format('d/m/Y')
            )
            ->line('Jatuh tempo: '.$this->invoice->due_date->format('d/m/Y'))
            ->action('Lihat Invoice', route('bookings.show', $this->invoice->booking_id))
            ->line('Silakan lakukan pembayaran sebelum tanggal jatuh tempo.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'order_id' => $this->invoice->order_id,
        ];
    }
}
