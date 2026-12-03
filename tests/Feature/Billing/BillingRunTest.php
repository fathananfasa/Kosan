<?php

namespace Tests\Feature\Billing;

use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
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
}
