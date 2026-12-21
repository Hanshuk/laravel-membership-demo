<?php
namespace App\Jobs;
use App\Models\Membership;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendMembershipWelcome implements ShouldQueue
{
    use Queueable;

    public function __construct(public Membership $membership) {}

    public function handle(): void
    {
        // Demo only: a real app would send a mailable here.
        // Keeping it queued shows the flow without needing SMTP set up.
        Log::info('Membership welcome email would be sent', [
            'membership_id' => $this->membership->id,
            'user_id' => $this->membership->user_id,
        ]);
    }
}
