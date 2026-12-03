<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\BillingService;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransService $midtrans,
        BillingService $billing,
    ): JsonResponse {
        $payload = $request->all();

        if (! $midtrans->verifySignature($payload)) {
            Log::warning('midtrans.webhook.invalid_signature', [
                'order_id' => $payload['order_id'] ?? null,
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $invoice = Invoice::query()
            ->where('order_id', (string) ($payload['order_id'] ?? ''))
            ->first();

        if ($invoice === null) {
            Log::info('midtrans.webhook.unknown_order', [
                'order_id' => $payload['order_id'] ?? null,
            ]);

            return response()->json(['message' => 'OK']);
        }

        if (! $this->grossAmountMatches($invoice, $payload)) {
            Log::warning('midtrans.webhook.amount_mismatch', [
                'order_id' => $invoice->order_id,
                'expected' => $invoice->amount,
                'received' => $payload['gross_amount'],
            ]);

            return response()->json(['message' => 'OK']);
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $handled = false;

        if (in_array($transactionStatus, ['capture', 'settlement'], true) && $fraudStatus !== 'challenge') {
            $handled = $billing->markPaid($invoice, $payload);
        } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            $handled = $billing->expire($invoice);
        }

        Log::info('midtrans.webhook.processed', [
            'order_id' => $invoice->order_id,
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus,
            'changed' => $handled,
        ]);

        return response()->json(['message' => 'OK']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function grossAmountMatches(Invoice $invoice, array $payload): bool
    {
        $grossAmount = $payload['gross_amount'] ?? null;

        return is_numeric($grossAmount)
            && (float) $grossAmount === (float) $invoice->amount;
    }
}
