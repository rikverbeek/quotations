<?php

declare(strict_types=1);

use App\Http\Controllers\Api\QuotationApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Webhook\PaymentCallbackController;
use App\Http\Middleware\ValidateQuotationAccess;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Quotations service
|--------------------------------------------------------------------------
| Public surface defined in docs/API.md. Auth model:
|   - sanctum: storefront BFF + admin UI
|   - signed token (ValidateQuotationAccess): public quotation links
|   - none:   the anonymous RFQ submission endpoint
*/

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('quotations')->group(function () {
    // Anonymous: a guest can request a quotation without an account.
    Route::post('request', [QuotationApiController::class, 'storeRequestForQuotation']);

    // Public, signed-token gated: view + accept a published quotation.
    Route::middleware([ValidateQuotationAccess::class . ':view'])
        ->get('{uuid}/public', [QuotationApiController::class, 'show']);

    Route::middleware([ValidateQuotationAccess::class . ':accept'])
        ->post('{uuid}/accept', [QuotationApiController::class, 'accept']);

    // Authenticated (admin/customer via Sanctum or OAuth).
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/', [QuotationApiController::class, 'index']);
        Route::get('{uuid}', [QuotationApiController::class, 'show']);
        Route::patch('{uuid}', [QuotationApiController::class, 'update']);
        Route::post('{uuid}/publish', [QuotationApiController::class, 'publish']);
        Route::post('{uuid}/convert', [QuotationApiController::class, 'convertToOrder']);
        Route::delete('{uuid}', [QuotationApiController::class, 'destroy']);
        Route::get('{uuid}/pdf', [QuotationApiController::class, 'pdf']);
    });
});

// Payment callback fan-in (provider keyed by URL segment).
Route::post('webhooks/payments/{provider}', [PaymentCallbackController::class, 'handle']);
