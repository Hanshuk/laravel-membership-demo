<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\MembershipController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\PlanController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/plans', [PlanController::class, 'index']);

// Payment provider callbacks are not logged in as a user.
// They are checked with an HMAC signature instead.
Route::post('/webhooks/payments', [PaymentWebhookController::class, 'handle']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/memberships', [MembershipController::class, 'index']);
    Route::post('/memberships', [MembershipController::class, 'store']);
    Route::get('/memberships/{membership}', [MembershipController::class, 'show']);
    Route::post('/memberships/{membership}/cancel', [MembershipController::class, 'cancel']);

    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::post('/invoices/{invoice}/pay', [InvoiceController::class, 'pay']);
});
