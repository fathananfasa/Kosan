<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use RuntimeException;

class MidtransService
{
    public function createSnapToken(Invoice $invoice, User $customer): string
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diatur.');
        }

        MidtransConfig::$serverKey = $serverKey;
        MidtransConfig::$clientKey = (string) config('services.midtrans.client_key');
        MidtransConfig::$isProduction = (bool) config('services.midtrans.is_production');

        $invoice->loadMissing('booking.room');
        $room = $invoice->booking->room;

        $customerDetails = [
            'first_name' => $customer->name,
            'email' => $customer->email,
        ];

        if (filled($customer->phone)) {
            $customerDetails['phone'] = $customer->phone;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $invoice->order_id,
                'gross_amount' => $invoice->amount,
            ],
            'item_details' => [
                [
                    'id' => (string) $room->id,
                    'price' => $invoice->amount,
                    'quantity' => 1,
                    'name' => mb_substr(
                        'Sewa '.$room->name.' '.$invoice->period_start->format('d/m/Y').' - '.$invoice->period_end->format('d/m/Y'),
                        0,
                        50,
                    ),
                ],
            ],
            'customer_details' => $customerDetails,
            'callbacks' => [
                'finish' => route('bookings.show', $invoice->booking_id),
            ],
        ];

        try {
            $token = Snap::getSnapToken($params);
        } catch (\Throwable $exception) {
            throw new RuntimeException('Gagal membuat Snap token: '.$exception->getMessage(), 0, $exception);
        }

        return (string) $token;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            return false;
        }

        if (
            ! is_string($payload['order_id'] ?? null)
            || ! is_string($payload['status_code'] ?? null)
            || ! is_string($payload['gross_amount'] ?? null)
            || ! is_string($payload['signature_key'] ?? null)
        ) {
            return false;
        }

        $orderId = $payload['order_id'];
        $statusCode = $payload['status_code'];
        $grossAmount = $payload['gross_amount'];
        $signature = $payload['signature_key'];

        if ($orderId === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signature);
    }
}
