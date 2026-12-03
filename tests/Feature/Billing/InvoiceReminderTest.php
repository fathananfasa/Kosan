<?php

namespace Tests\Feature\Billing;

use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\InvoiceReminderLog;
use App\Notifications\InvoiceReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvoiceReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createUnpaidInvoice(Booking $booking): Invoice
    {
        return Invoice::factory()->create([
            'booking_id' => $booking->id,
            'period_start' => '2026-03-01',
            'period_end' => '2026-04-01',
            'due_date' => '2026-03-01',
            'amount' => 1_500_000,
            'status' => InvoiceStatus::Unpaid,
        ]);
    }

    private function createActiveBooking(): Booking
    {
        return Booking::factory()->active()->create([
            'next_billing_date' => '2026-04-01',
        ]);
    }

    public function test_sends_h_minus_seven_reminder_once(): void
    {
        Carbon::setTestNow('2026-02-22 01:00:00');

        $booking = $this->createActiveBooking();
        $invoice = $this->createUnpaidInvoice($booking);

        $this->artisan('billing:run')->assertSuccessful();

        Notification::assertSentToTimes($booking->tenant, InvoiceReminder::class, 1);
        Notification::assertSentTo(
            $booking->tenant,
            InvoiceReminder::class,
            fn (InvoiceReminder $notification): bool => $notification->invoice->is($invoice)
                && $notification->daysBefore === 7,
        );

        $log = InvoiceReminderLog::sole();

        $this->assertSame($invoice->id, $log->invoice_id);
        $this->assertSame(7, $log->days_before);
        $this->assertNotNull($log->sent_at);
    }

    public function test_rerunning_same_day_does_not_send_duplicate_reminder(): void
    {
        Carbon::setTestNow('2026-02-22 01:00:00');

        $booking = $this->createActiveBooking();
        $this->createUnpaidInvoice($booking);

        $this->artisan('billing:run')->assertSuccessful();
        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(1, InvoiceReminderLog::count());
        Notification::assertSentToTimes($booking->tenant, InvoiceReminder::class, 1);
    }

    public function test_does_not_send_reminder_on_other_days(): void
    {
        $booking = $this->createActiveBooking();
        $this->createUnpaidInvoice($booking);

        foreach (['2026-02-23', '2026-02-25', '2026-02-27', '2026-03-01'] as $date) {
            Carbon::setTestNow($date.' 01:00:00');

            $this->artisan('billing:run')->assertSuccessful();
        }

        $this->assertSame(0, InvoiceReminderLog::count());
        Notification::assertNothingSent();
    }

    public function test_sends_h_minus_three_and_h_minus_one_reminders(): void
    {
        $booking = $this->createActiveBooking();
        $this->createUnpaidInvoice($booking);

        Carbon::setTestNow('2026-02-26 01:00:00');
        $this->artisan('billing:run')->assertSuccessful();

        Carbon::setTestNow('2026-02-28 01:00:00');
        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame([1, 3], InvoiceReminderLog::query()->orderBy('days_before')->pluck('days_before')->all());
        Notification::assertSentToTimes($booking->tenant, InvoiceReminder::class, 2);
    }

    public function test_paid_and_expired_invoices_produce_no_reminder(): void
    {
        Carbon::setTestNow('2026-02-22 01:00:00');

        $paidBooking = $this->createActiveBooking();
        Invoice::factory()->paid()->create([
            'booking_id' => $paidBooking->id,
            'period_start' => '2026-03-01',
            'period_end' => '2026-04-01',
            'due_date' => '2026-03-01',
        ]);

        $expiredBooking = $this->createActiveBooking();
        Invoice::factory()->create([
            'booking_id' => $expiredBooking->id,
            'period_start' => '2026-03-01',
            'period_end' => '2026-04-01',
            'due_date' => '2026-03-01',
            'status' => InvoiceStatus::Expired,
        ]);

        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(0, InvoiceReminderLog::count());
        Notification::assertNothingSent();
    }
}
