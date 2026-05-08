<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Placeholder webhook receiver for payment provider callbacks (Briqpay,
 * Klarna, Svea, etc.). Today these live in the cadre monolith — this
 * controller exists so the surface area is visible in the standalone
 * shape and reserves the URL space.
 */
class PaymentCallbackController extends Controller
{
    public function handle(Request $request, string $provider): JsonResponse
    {
        // TODO: verify signature for $provider, locate quotation, mark
        // payment outcome, dispatch QuotationStatusChanged where relevant.
        throw new \LogicException('Not implemented');
    }
}
