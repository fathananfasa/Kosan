<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(private readonly MidtransService $midtrans) {}

    public function createFirstInvoice(Booking $booking): Invoice
    {
        $start = $booking->start_date->copy()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        $invoice = $booking->invoices()->create([
            'order_id' => 'INV-'.$booking->id.'-'.$start->format('Ymd'),
            'amount' => $booking->price_monthly,
            'period_start' => $start,
            'period_end' => $end,
            'due_date' => $start,
            'status' => InvoiceStatus::Unpaid,
        ]);

        $token = $this->midtrans->createSnapToken($invoice, $booking->tenant);

        $invoice->update(['snap_token' => $token]);

        return $invoice->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function markPaid(Invoice $invoice, array $payload = []): bool
    {
        return DB::transaction(function () use ($invoice, $payload): bool {
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status === InvoiceStatus::Paid) {
                return false;
            }

            $lockedInvoice->update([
                'status' => InvoiceStatus::Paid,
                'payment_type' => $payload['payment_type'] ?? $lockedInvoice->payment_type,
                'paid_at' => now(),
            ]);

            $booking = Booking::query()
                ->whereKey($lockedInvoice->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status === BookingStatus::Pending) {
                $booking->update([
                    'status' => BookingStatus::Active,
                    'next_billing_date' => $lockedInvoice->period_end,
                ]);
            } elseif (
                $booking->status === BookingStatus::Active
                && ($booking->next_billing_date === null || $booking->next_billing_date->lt($lockedInvoice->period_end))
            ) {
                $booking->update(['next_billing_date' => $lockedInvoice->period_end]);
            }

            if ($booking->status === BookingStatus::Active) {
                $booking->room()->update(['status' => RoomStatus::Occupied->value]);
            }

            return true;
        });
    }

    public function expire(Invoice $invoice): bool
    {
        return DB::transaction(function () use ($invoice): bool {
            $lockedInvoice = Invoice::query()
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->status !== InvoiceStatus::Unpaid) {
                return false;
            }

            $lockedInvoice->update(['status' => InvoiceStatus::Expired]);

            return true;
        });
    }
}
