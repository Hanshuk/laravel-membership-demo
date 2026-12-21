<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $invoices = Invoice::whereHas('membership', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->latest()->get();

        return response()->json(['data' => $invoices]);
    }

    // Demo payment stub. No real money moves here.
    // In production this is where a gateway checkout would start,
    // and the invoice would only be marked paid from the webhook.
    public function pay(Request $request, Invoice $invoice): JsonResponse
    {
        abort_unless($invoice->membership->user_id === $request->user()->id, 403);

        $invoice->markPaid();

        return response()->json(['data' => $invoice->fresh()]);
    }
}
