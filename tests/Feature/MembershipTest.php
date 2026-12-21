<?php
namespace Tests\Feature;
use App\Jobs\SendMembershipWelcome;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private function makePlan(): Plan
    {
        return Plan::create([
            'name' => 'Pro Monthly', 'slug' => 'pro-monthly',
            'price_cents' => 99900, 'currency' => 'INR',
            'interval' => 'month', 'is_active' => true,
        ]);
    }

    public function test_plans_are_public(): void
    {
        $this->makePlan();

        $this->getJson('/api/plans')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'pro-monthly');
    }

    public function test_subscribing_creates_membership_and_first_invoice(): void
    {
        Queue::fake();
        $plan = $this->makePlan();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/memberships', ['plan_id' => $plan->id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.invoices.0.amount_cents', 99900)
            ->assertJsonPath('data.invoices.0.status', 'open');

        $this->assertDatabaseCount('memberships', 1);
        $this->assertDatabaseCount('invoices', 1);
        Queue::assertPushed(SendMembershipWelcome::class);
    }

    public function test_user_cannot_see_another_users_membership(): void
    {
        $plan = $this->makePlan();
        $owner = User::factory()->create();
        $membership = Membership::create([
            'user_id' => $owner->id, 'plan_id' => $plan->id,
            'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addMonth(),
        ]);

        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/memberships/{$membership->id}")->assertForbidden();
    }

    public function test_user_can_cancel_own_membership(): void
    {
        Queue::fake();
        $plan = $this->makePlan();
        Sanctum::actingAs(User::factory()->create());

        $id = $this->postJson('/api/memberships', ['plan_id' => $plan->id])
            ->assertCreated()->json('data.id');

        $this->postJson("/api/memberships/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_demo_pay_marks_invoice_paid(): void
    {
        Queue::fake();
        $plan = $this->makePlan();
        Sanctum::actingAs(User::factory()->create());

        $invoiceId = $this->postJson('/api/memberships', ['plan_id' => $plan->id])
            ->assertCreated()->json('data.invoices.0.id');

        $this->postJson("/api/invoices/{$invoiceId}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');
    }
}
