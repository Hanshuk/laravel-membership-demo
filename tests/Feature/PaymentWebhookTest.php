<?php
namespace Tests\Feature;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.demo_payments.webhook_secret' => 'test-secret']);

        $plan = Plan::create([
            'name' => 'Pro', 'slug' => 'pro', 'price_cents' => 99900,
            'currency' => 'INR', 'interval' => 'month', 'is_active' => true,
        ]);
        $membership = Membership::create([
            'user_id' => User::factory()->create()->id, 'plan_id' => $plan->id,
            'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addMonth(),
        ]);
        $this->invoice = Invoice::create([
            'membership_id' => $membership->id, 'number' => 'INV-TEST123',
            'amount_cents' => 99900, 'currency' => 'INR', 'status' => 'open',
        ]);
    }

    private function sendWebhook(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload);
        $signature ??= hash_hmac('sha256', $body, 'test-secret');

        return $this->call('POST', '/api/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        ], $body);
    }

    public function test_payment_succeeded_marks_invoice_paid(): void
    {
        $this->sendWebhook([
            'event_id' => 'evt_1', 'type' => 'payment.succeeded',
            'invoice_number' => 'INV-TEST123',
        ])->assertOk();

        $this->assertSame('paid', $this->invoice->fresh()->status);
    }

    public function test_same_event_twice_is_a_no_op(): void
    {
        $payload = [
            'event_id' => 'evt_2', 'type' => 'payment.succeeded',
            'invoice_number' => 'INV-TEST123',
        ];

        $this->sendWebhook($payload)->assertOk();
        $paidAt = $this->invoice->fresh()->paid_at;

        $this->sendWebhook($payload)->assertOk()
            ->assertJsonPath('message', 'Already processed.');

        $this->assertEquals($paidAt, $this->invoice->fresh()->paid_at);
        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_bad_signature_is_rejected(): void
    {
        $this->sendWebhook([
            'event_id' => 'evt_3', 'type' => 'payment.succeeded',
            'invoice_number' => 'INV-TEST123',
        ], 'not-a-real-signature')->assertUnauthorized();

        $this->assertSame('open', $this->invoice->fresh()->status);
    }

    public function test_payment_failed_marks_membership_past_due(): void
    {
        $this->sendWebhook([
            'event_id' => 'evt_4', 'type' => 'payment.failed',
            'invoice_number' => 'INV-TEST123',
        ])->assertOk();

        $this->assertSame('past_due', $this->invoice->membership->fresh()->status);
    }
}
