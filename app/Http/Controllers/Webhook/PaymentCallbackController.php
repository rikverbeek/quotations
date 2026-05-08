<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Events\QuotationStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Quotation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Webhook receiver for payment provider callbacks (Briqpay, Klarna, Svea,
 * Dibs). Verifies the per-provider shared secret, records every payload to
 * `webhook_events`, and (when the payload references a known quotation)
 * advances the quotation status.
 */
class PaymentCallbackController extends Controller
{
    /** Providers we currently know how to verify. */
    private const KNOWN = ['briqpay', 'klarna', 'svea', 'dibs'];

    public function handle(Request $request, string $provider): JsonResponse
    {
        $provider = strtolower($provider);
        if (! in_array($provider, self::KNOWN, true)) {
            abort(404, 'Unknown payment provider.');
        }

        $secret = (string) config("quotations.payment_secrets.{$provider}", '');
        if ($secret !== '') {
            $supplied = (string) $request->header('X-Webhook-Secret', '');
            if (! hash_equals($secret, $supplied)) {
                abort(401, 'Invalid webhook signature.');
            }
        }

        $payload = $request->all();
        $quotationUuid = (string) ($payload['quotation_uuid'] ?? '');

        DB::table('webhook_events')->insert([
            'direction' => 'inbound',
            'source' => $provider,
            'event_type' => 'payment.callback',
            'quotation_uuid' => $quotationUuid !== '' ? $quotationUuid : null,
            'payload' => json_encode($payload),
            'delivery_status' => 'received',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($quotationUuid !== '') {
            $quotation = Quotation::where('uuid', $quotationUuid)->first();
            if ($quotation && isset($payload['status'])) {
                $previous = $quotation->status;
                $next = (string) $payload['status'];
                if ($next !== '' && $next !== $previous) {
                    $quotation->status = $next;
                    $quotation->save();
                    Event::dispatch(new QuotationStatusChanged($quotation, $previous, $next));
                }
            }
        }

        return new JsonResponse(['ok' => true], 200);
    }
}
