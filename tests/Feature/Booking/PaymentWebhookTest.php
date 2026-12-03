<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Booking $booking;

    private Invoice $invoice;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'test-server-key']);

        $tenant = User::factory()->create();
        $this->room = Room::factory()->create(['price_monthly' => 1_500_000]);
        $this->booking = Booking::factory()->for($this->room)->for($tenant, 'tenant')->create([
            'status' => BookingStatus::Pending,
            'price_monthly' => 1_500_000,
            'start_date' => '2026-01-20',
        ]);
        $this->invoice = Invoice::factory()->for($this->booking)->create([
            'order_id' => 'INV-'.$this->booking->id.'-20260120',
            'amount' => 1_500_000,
            'period_start' => '2026-01-20',
            'period_end' => '2026-02-20',
            'due_date' => '2026-01-20',
            'status' => InvoiceStatus::Unpaid,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => $this->invoice->order_id,
            'status_code' => '200',
            'gross_amount' => '1500000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
        ], $overrides);

        $payload['signature_key'] = $overrides['signature_key']
            ?? hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key');

        return $payload;
    }

    public function test_valid_settlement_activates_booking_and_occupies_room(): void
    {
        Carbon::setTestNow('2026-01-20 10:00:00');

        $this->postJson('/api/midtrans/webhook', $this->payload())
            ->assertOk()
            ->assertJson(['message' => 'OK']);

        $invoice = $this->invoice->fresh();

        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame('bank_transfer', $invoice->payment_type);

        $booking = $this->booking->fresh();

        $this->assertSame(BookingStatus::Active, $booking->status);
        $this->assertSame('2026-02-20', $booking->next_billing_date->toDateString());
        $this->assertNull($booking->ended_at);
        $this->assertSame(RoomStatus::Occupied, $this->room->fresh()->status);
    }

    public function test_invalid_signature_is_rejected_without_changing_data(): void
    {
        $this->postJson('/api/midtrans/webhook', $this->payload(['signature_key' => 'wrong-signature']))
            ->assertForbidden();

        $this->assertSame(InvoiceStatus::Unpaid, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
        $this->assertSame(RoomStatus::Available, $this->room->fresh()->status);
    }

    public function test_duplicate_settlement_webhook_is_idempotent(): void
    {
        Carbon::setTestNow('2026-01-20 10:00:00');

        $this->postJson('/api/midtrans/webhook', $this->payload())->assertOk();
        $paidAt = $this->invoice->fresh()->paid_at;
        $nextBillingDate = $this->booking->fresh()->next_billing_date;

        Carbon::setTestNow('2026-01-20 12:00:00');

        $this->postJson('/api/midtrans/webhook', $this->payload())->assertOk();

        $this->assertTrue($paidAt->equalTo($this->invoice->fresh()->paid_at));
        $this->assertTrue($nextBillingDate->equalTo($this->booking->fresh()->next_billing_date));
        $this->assertSame(1, Invoice::count());
    }

    public function test_expire_webhook_expires_unpaid_invoice_without_ending_booking(): void
    {
        $this->postJson('/api/midtrans/webhook', $this->payload(['transaction_status' => 'expire']))
            ->assertOk();

        $this->assertSame(InvoiceStatus::Expired, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
        $this->assertSame(RoomStatus::Available, $this->room->fresh()->status);
    }

    public function test_late_settlement_on_expired_invoice_records_payment_without_reviving_booking(): void
    {
        $this->invoice->update(['status' => InvoiceStatus::Expired]);
        $this->booking->update(['status' => BookingStatus::Cancelled]);

        $this->postJson('/api/midtrans/webhook', $this->payload())->assertOk();

        $this->assertSame(InvoiceStatus::Paid, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $this->booking->fresh()->status);
        $this->assertSame(RoomStatus::Available, $this->room->fresh()->status);
    }

    public function test_challenge_fraud_status_does_not_activate_booking(): void
    {
        $this->postJson('/api/midtrans/webhook', $this->payload([
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]))->assertOk();

        $this->assertSame(InvoiceStatus::Unpaid, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }

    public function test_amount_mismatch_does_not_mark_invoice_paid(): void
    {
        $this->postJson('/api/midtrans/webhook', $this->payload(['gross_amount' => '1.00']))
            ->assertOk();

        $this->assertSame(InvoiceStatus::Unpaid, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
        $this->assertSame(RoomStatus::Available, $this->room->fresh()->status);
    }

    public function test_unknown_order_is_acknowledged_without_changes(): void
    {
        $this->postJson('/api/midtrans/webhook', $this->payload(['order_id' => 'UNKNOWN-ORDER']))
            ->assertOk();

        $this->assertSame(InvoiceStatus::Unpaid, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }

    public function test_webhooks_are_rejected_when_server_key_is_empty(): void
    {
        config(['services.midtrans.server_key' => '']);

        $this->postJson('/api/midtrans/webhook', $this->payload())->assertForbidden();

        $this->assertSame(InvoiceStatus::Unpaid, $this->invoice->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $this->booking->fresh()->status);
    }
}
