<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Plan;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $memberships = $request->user()->memberships()
            ->with(['plan', 'invoices'])
            ->latest()
            ->get();

        return response()->json(['data' => $memberships]);
    }

    public function store(Request $request, MembershipService $service): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
        ]);

        $plan = Plan::active()->findOrFail($data['plan_id']);
        $membership = $service->subscribe($request->user(), $plan);

        return response()->json(['data' => $membership], 201);
    }

    public function show(Request $request, Membership $membership): JsonResponse
    {
        $this->ensureOwner($request, $membership);

        return response()->json(['data' => $membership->load(['plan', 'invoices'])]);
    }

    public function cancel(Request $request, Membership $membership, MembershipService $service): JsonResponse
    {
        $this->ensureOwner($request, $membership);

        return response()->json(['data' => $service->cancel($membership)]);
    }

    private function ensureOwner(Request $request, Membership $membership): void
    {
        abort_unless($membership->user_id === $request->user()->id, 403);
    }
}
