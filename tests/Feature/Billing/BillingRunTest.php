<?php

namespace Tests\Feature\Billing;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Notifications\BookingEnded;
use App\Notifications\InvoiceCreated;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Mockery\MockInterface;
use Tests\TestCase;

class BillingRunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-03-01 01:00:00');
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function mockSnapTokenOnce(): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-token-test');
        });
    }

    private function mockNoSnapToken(): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createSnapToken');
        });
    }

    public function test_generates_invoice_for_active_booking_due_within_seven_days(): void
    {
        $this->mockSnapTokenOnce();

        $booking = Booking::factory()->active()->create([
            'start_date' => '2026-02-08',
            'next_billing_date' => '2026-03-08',
            'price_monthly' => 1_500_000,
        ]);

        $this->artisan('billing:run')->assertSuccessful();

        $invoice = Invoice::sole();

        $this->assertSame($booking->id, $invoice->booking_id);
        $this->assertSame('INV-'.$booking->id.'-20260308', $invoice->order_id);
        $this->assertSame(1_500_000, $invoice->amount);
        $this->assertSame('2026-03-08', $invoice->period_start->toDateString());
        $this->assertSame('2026-04-08', $invoice->period_end->toDateString());
        $this->assertSame('2026-03-08', $invoice->due_date->toDateString());
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame('snap-token-test', $invoice->snap_token);

        Notification::assertSentTo(
            $booking->tenant,
            InvoiceCreated::class,
            fn (InvoiceCreated $notification): bool => $notification->invoice->is($invoice),
        );
    }

    public function test_running_command_twice_creates_a_single_invoice(): void
    {
        $this->mockSnapTokenOnce();

        $booking = Booking::factory()->active()->create([
            'start_date' => '2026-02-08',
            'next_billing_date' => '2026-03-08',
        ]);

        $this->artisan('billing:run')->assertSuccessful();
        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(1, Invoice::count());

        Notification::assertSentToTimes($booking->tenant, InvoiceCreated::class, 1);
    }

    public function test_skips_booking_with_cancel_request(): void
    {
        $this->mockNoSnapToken();

        Booking::factory()->active()->create([
            'next_billing_date' => '2026-03-08',
            'cancel_requested_at' => now(),
        ]);

        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(0, Invoice::count());
        Notification::assertNothingSent();
    }

    public function test_skips_booking_due_more_than_seven_days_away(): void
    {
        $this->mockNoSnapToken();

        Booking::factory()->active()->create([
            'next_billing_date' => '2026-03-09',
        ]);

        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(0, Invoice::count());
        Notification::assertNothingSent();
    }

    public function test_ends_booking_after_grace_period_and_frees_room(): void
    {
        $booking = Booking::factory()->active()->create([
            'next_billing_date' => '2026-02-01',
        ]);
        $booking->room()->update(['status' => RoomStatus::Occupied]);
        $invoice = Invoice::factory()->create([
            'booking_id' => $booking->id,
            'due_date' => '2026-02-01',
            'period_start' => '2026-02-01',
            'period_end' => '2026-03-01',
            'status' => InvoiceStatus::Unpaid,
        ]);

        Carbon::setTestNow('2026-02-04 01:00:00');
        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(BookingStatus::Active, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Occupied, $booking->room->refresh()->status);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->refresh()->status);

        Carbon::setTestNow('2026-02-05 01:00:00');
        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(BookingStatus::Ended, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Available, $booking->room->refresh()->status);
        $this->assertSame(InvoiceStatus::Expired, $invoice->refresh()->status);
        Notification::assertSentTo($booking->tenant, BookingEnded::class);
    }

    public function test_ends_stopped_booking_on_next_billing_date(): void
    {
        $booking = Booking::factory()->active()->create([
            'next_billing_date' => '2026-03-01',
            'cancel_requested_at' => '2026-02-20 10:00:00',
        ]);
        $booking->room()->update(['status' => RoomStatus::Occupied]);

        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(BookingStatus::Ended, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Available, $booking->room->refresh()->status);
        Notification::assertSentTo($booking->tenant, BookingEnded::class);
    }

    public function test_cancels_pending_booking_older_than_one_day(): void
    {
        $stale = Booking::factory()->create([
            'status' => BookingStatus::Pending,
            'created_at' => now()->subHours(25),
        ]);
        $fresh = Booking::factory()->create([
            'status' => BookingStatus::Pending,
            'created_at' => now()->subHours(23),
        ]);
        $staleInvoice = Invoice::factory()->create(['booking_id' => $stale->id, 'status' => InvoiceStatus::Unpaid]);

        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(BookingStatus::Cancelled, $stale->refresh()->status);
        $this->assertSame(InvoiceStatus::Expired, $staleInvoice->refresh()->status);
        $this->assertSame(BookingStatus::Pending, $fresh->refresh()->status);
        Notification::assertNothingSent();
    }
}
