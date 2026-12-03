<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Notifications\BookingEnded;
use App\Notifications\InvoiceCreated;
use App\Notifications\InvoiceReminder;
use App\Notifications\PaymentReceived;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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
                        $lockedBooking = Booking::query()
                            ->with('tenant')
                            ->whereKey($booking->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if (
                            $lockedBooking->status !== BookingStatus::Active
                            || $lockedBooking->cancel_requested_at !== null
                            || $lockedBooking->next_billing_date === null
                            || $lockedBooking->next_billing_date->gt(now()->addDays(7)->startOfDay())
                        ) {
                            return new Invoice;
                        }

                        $invoice = $this->createInvoiceForPeriod($lockedBooking, $lockedBooking->next_billing_date);

                        if ($invoice->wasRecentlyCreated) {
                            DB::afterCommit(function () use ($lockedBooking, $invoice): void {
                                $lockedBooking->tenant->notify(new InvoiceCreated($invoice));
                            });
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

    public function sendDueReminders(): int
    {
        $sent = 0;

        foreach ([7, 3, 1] as $daysBefore) {
            $dueDate = now()->addDays($daysBefore)->toDateString();

            Invoice::query()
                ->with(['booking.tenant'])
                ->where('status', InvoiceStatus::Unpaid->value)
                ->whereDate('due_date', $dueDate)
                ->whereHas('booking', function ($query): void {
                    $query->where('status', BookingStatus::Active->value);
                })
                ->whereDoesntHave('reminderLogs', function ($query) use ($daysBefore): void {
                    $query->where('days_before', $daysBefore);
                })
                ->orderBy('id')
                ->chunkById(100, function ($invoices) use (&$sent, $daysBefore): void {
                    foreach ($invoices as $invoice) {
                        $created = DB::transaction(function () use ($invoice, $daysBefore): bool {
                            $log = $invoice->reminderLogs()->firstOrCreate(
                                ['days_before' => $daysBefore],
                                ['sent_at' => now()],
                            );

                            if (! $log->wasRecentlyCreated) {
                                return false;
                            }

                            DB::afterCommit(function () use ($invoice, $daysBefore): void {
                                $invoice->booking->tenant->notify(new InvoiceReminder($invoice, $daysBefore));
                            });

                            return true;
                        });

                        if ($created) {
                            $sent++;
                        }
                    }
                });
        }

        return $sent;
    }

    public function endCancelledBookings(): int
    {
        return $this->endBookingsWhere(
            Booking::query()
                ->where('status', BookingStatus::Active->value)
                ->whereNotNull('cancel_requested_at')
                ->whereDate('next_billing_date', '<=', now()->toDateString()),
        );
    }

    public function endOverdueBookings(): int
    {
        $ended = 0;

        Invoice::query()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->whereDate('due_date', '<', now()->subDays(3)->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($invoices) use (&$ended): void {
                foreach ($invoices as $invoice) {
                    $didEnd = DB::transaction(function () use ($invoice): bool {
                        $lockedInvoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->first();

                        if ($lockedInvoice === null || $lockedInvoice->status !== InvoiceStatus::Unpaid) {
                            return false;
                        }

                        $booking = Booking::query()->whereKey($lockedInvoice->booking_id)->lockForUpdate()->first();

                        if ($booking === null || ! in_array($booking->status, [BookingStatus::Active, BookingStatus::Pending], true)) {
                            $lockedInvoice->update(['status' => InvoiceStatus::Expired]);

                            return false;
                        }

                        $this->endBooking($booking);

                        return true;
                    });

                    if ($didEnd) {
                        $ended++;
                    }
                }
            });

        return $ended;
    }

    public function cancelStalePendingBookings(): int
    {
        $cancelled = 0;

        Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->where('created_at', '<', now()->subDay())
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use (&$cancelled): void {
                foreach ($bookings as $booking) {
                    $didCancel = DB::transaction(function () use ($booking): bool {
                        $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

                        if ($lockedBooking === null || $lockedBooking->status !== BookingStatus::Pending) {
                            return false;
                        }

                        $lockedBooking->invoices()->where('status', InvoiceStatus::Unpaid->value)->update(['status' => InvoiceStatus::Expired]);
                        $lockedBooking->update(['status' => BookingStatus::Cancelled]);

                        return true;
                    });

                    if ($didCancel) {
                        $cancelled++;
                    }
                }
            });

        return $cancelled;
    }

    /**
     * @param  Builder<Booking>  $query
     */
    private function endBookingsWhere($query): int
    {
        $ended = 0;

        $query->orderBy('id')->chunkById(100, function ($bookings) use (&$ended): void {
            foreach ($bookings as $booking) {
                $didEnd = DB::transaction(function () use ($booking): bool {
                    $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

                    if ($lockedBooking === null || $lockedBooking->status !== BookingStatus::Active) {
                        return false;
                    }

                    $this->endBooking($lockedBooking);

                    return true;
                });

                if ($didEnd) {
                    $ended++;
                }
            }
        });

        return $ended;
    }

    private function endBooking(Booking $booking): void
    {
        $booking->invoices()->where('status', InvoiceStatus::Unpaid->value)->update(['status' => InvoiceStatus::Expired]);
        $booking->update(['status' => BookingStatus::Ended, 'ended_at' => now()]);
        $booking->room()->update(['status' => RoomStatus::Available->value]);
        DB::afterCommit(function () use ($booking): void {
            $booking->tenant->notify(new BookingEnded($booking->load('room')));
        });
    }

    /**
     * @return array{generated: int, reminders: int, stopped: int, overdue: int, stale_pending: int}
     */
    public function runDaily(): array
    {
        $summary = [
            'generated' => $this->generateDueInvoices(),
            'reminders' => $this->sendDueReminders(),
            'stopped' => $this->endCancelledBookings(),
            'overdue' => $this->endOverdueBookings(),
            'stale_pending' => $this->cancelStalePendingBookings(),
        ];

        Log::info('billing:run selesai', $summary);

        return $summary;
    }

    public function requestCancellation(Booking $booking): bool
    {
        return DB::transaction(function () use ($booking): bool {
            $lockedBooking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status !== BookingStatus::Active) {
                return false;
            }

            $lockedBooking->update(['cancel_requested_at' => $lockedBooking->cancel_requested_at ?? now()]);
            $lockedBooking->invoices()
                ->where('status', InvoiceStatus::Unpaid->value)
                ->whereDate('period_start', '>=', $lockedBooking->next_billing_date)
                ->update(['status' => InvoiceStatus::Expired]);

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function markPaid(Invoice $invoice, array $payload = []): bool
    {
        $changed = DB::transaction(function () use ($invoice, $payload): bool {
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

            $lockedInvoice->load('booking.tenant');

            return true;
        });

        if ($changed) {
            $invoice->refresh()->load('booking.tenant');
            $invoice->booking->tenant->notify(new PaymentReceived($invoice));
        }

        return $changed;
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
