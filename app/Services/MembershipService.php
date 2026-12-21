<?php
namespace App\Services;
use App\Jobs\SendMembershipWelcome;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MembershipService
{
    // One place for the subscribe flow so the controller stays thin.
    // Creates the membership and its first invoice together, or neither.
    public function subscribe(User $user, Plan $plan): Membership
    {
        $membership = DB::transaction(function () use ($user, $plan) {
            $startsAt = now();
            $endsAt = $plan->interval === 'year'
                ? $startsAt->copy()->addYear()
                : $startsAt->copy()->addMonth();

            $membership = Membership::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            Invoice::create([
                'membership_id' => $membership->id,
                'number' => 'INV-'.Str::upper(Str::random(10)),
                'amount_cents' => $plan->price_cents,
                'currency' => $plan->currency,
                'status' => 'open',
                'due_at' => now()->addDays(7),
            ]);

            return $membership;
        });

        SendMembershipWelcome::dispatch($membership);

        return $membership->load(['plan', 'invoices']);
    }

    public function cancel(Membership $membership): Membership
    {
        // Cancel means "do not renew". Access stays until ends_at,
        // which is how most membership systems I have worked on behave.
        $membership->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        return $membership;
    }
}
