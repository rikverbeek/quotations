<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\QuotationConvertedToOrder;
use App\Events\QuotationCreated;
use App\Events\QuotationExpired;
use App\Events\QuotationPublished;
use App\Events\QuotationStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Generic outbound webhook fan-out. Bound to all Quotation* events.
 *
 * Phase 0: persists every event into `webhook_events` so we always
 * have an audit trail, then *optionally* POSTs to a configured
 * single subscriber URL (`services.fanout.url`). Most local dev runs
 * have no subscriber configured — that's fine, the row is still written.
 *
 * Phase 1: per-subscriber registry, queued retries with backoff,
 * dead-letter queue, HMAC signing.
 */
class FanOutWebhookEvent
{
    public function handle(object $event): void
    {
        [$type, $payload, $uuid] = $this->describe($event);

        DB::table('webhook_events')->insert([
            'direction' => 'outbound',
            'source' => $event::class,
            'event_type' => $type,
            'quotation_uuid' => $uuid,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'delivery_status' => 'recorded',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $url = (string) config('services.fanout.url', '');
        if ($url === '') {
            return; // No subscriber configured — recording is enough.
        }

        // Phase 1: replace with HMAC-signed, queued, retried POST.
        try {
            \Illuminate\Support\Facades\Http::timeout(5)->post($url, [
                'type' => $type,
                'data' => $payload,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Webhook fan-out failed', ['error' => $e->getMessage(), 'type' => $type]);
        }
    }

    /** @return array{0:string,1:array<string,mixed>,2:?string} */
    private function describe(object $event): array
    {
        $base = match (true) {
            $event instanceof QuotationCreated => ['quotation.created', $event->quotation->uuid],
            $event instanceof QuotationPublished => ['quotation.published', $event->quotation->uuid],
            $event instanceof QuotationStatusChanged => ['quotation.status_changed', $event->quotation->uuid],
            $event instanceof QuotationConvertedToOrder => ['quotation.converted', $event->quotation->uuid],
            $event instanceof QuotationExpired => ['quotation.expired', $event->quotation->uuid],
            default => ['quotation.unknown', null],
        };

        $payload = ['quotation_uuid' => $base[1]];

        if ($event instanceof QuotationStatusChanged) {
            $payload['from'] = $event->fromStatus;
            $payload['to'] = $event->toStatus;
        }
        if ($event instanceof QuotationPublished) {
            $payload['public_url'] = $event->publicUrl;
        }
        if ($event instanceof QuotationConvertedToOrder) {
            $payload['order_id'] = $event->orderId;
        }

        return [$base[0], $payload, $base[1]];
    }
}
