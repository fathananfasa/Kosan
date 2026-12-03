<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Notifications\InvoiceCreated;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingService
{
    public function __construct(private readonly MidtransService $midtrans) {}

    public function createFirstInvoice(Booking $booking): Invoice
    {
        return $this->createInvoiceForPeriod($booking, $booking->start_date);
    }

    public function createInvoiceForPeriod(Booking $booking, CarbonInterface $periodStart): Invoice
    {
        $start = $periodStart->copy()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        $invoice = $booking->invoices()->firstOrCreate(
            ['period_start' => $start],
            [
                'order_id' => 'INV-'.$booking->id.'-'.$start->format('Ymd'),
                'amount' => $booking->price_monthly,
                'period_end' => $end,
                'due_date' => $start,
                'status' => InvoiceStatus::Unpaid,
            ],
        );

        if ($invoice->wasRecentlyCreated) {
            $token = $this->midtrans->createSnapToken($invoice, $booking->tenant);

            $invoice->update(['snap_token' => $token]);
            $invoice->refresh();
        }

        return $invoice;
    }

    public function generateDueInvoices(): int
    {
        $dueBy = now()->addDays(7)->toDateString();
        $generated = 0;

        Booking::query()
            ->with('tenant')
            ->where('status', BookingStatus::Active->value)
            ->whereNotNull('next_billing_date')
            ->whereDate('next_billing_date', '<=', $dueBy)
            ->whereNull('cancel_requested_at')
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$generated): void {
                foreach ($bookings as $booking) {
                    $invoice = DB::transaction(function () use ($booking): Invoice {
                        $invoice = $this->createInvoiceForPeriod($booking, $booking->next_billing_date);

                        if ($invoice->wasRecentlyCreated) {
                            $booking->tenant->notify(new InvoiceCreated($invoice));
                        }

                        return $invoice;
                    });

                    if ($invoice->wasRecentlyCreated) {
                        $generated++;
                    }
                }
            });

        return $generated;
    }

    /**
     * @return array{generated: int}
     */
    public function runDaily(): array
    {
        $summary = ['generated' => $this->generateDueInvoices()];

        Log::info('billing:run selesai', $summary);

        return $summary;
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
