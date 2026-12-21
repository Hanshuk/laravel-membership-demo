<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        if (! $this->signatureIsValid($request)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $data = $request->validate([
            'event_id' => ['required', 'string'],
            'type' => ['required', 'string'],
            'invoice_number' => ['nullable', 'string'],
        ]);

        // Providers retry webhooks, so the same event can arrive twice.
        // event_id is unique in the database; a repeat is a no-op.
        $event = WebhookEvent::firstOrCreate(
            ['event_id' => $data['event_id']],
            ['type' => $data['type'], 'payload' => $request->all()],
        );

        if ($event->processed_at) {
            return response()->json(['message' => 'Already processed.']);
        }

        $invoice = Invoice::where('number', $data['invoice_number'] ?? '')->first();

        if ($invoice && $data['type'] === 'payment.succeeded') {
            $invoice->markPaid();
        }

        if ($invoice && $data['type'] === 'payment.failed') {
            $invoice->membership->update(['status' => 'past_due']);
        }

        $event->update(['processed_at' => now()]);

        return response()->json(['message' => 'OK']);
    }

    private function signatureIsValid(Request $request): bool
    {
        $secret = config('services.demo_payments.webhook_secret');

        if (! $secret) {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, (string) $request->header('X-Webhook-Signature'));
    }
}
