<?php

declare(strict_types=1);

namespace App\Listeners;

/**
 * Generic outbound webhook fan-out. Bound to all Quotation* events.
 * Posts a normalised CloudEvent envelope to FANOUT_WEBHOOK_URL (or to
 * a per-subscriber registry once we have one).
 */
class FanOutWebhookEvent
{
    public function handle(object $event): void
    {
        // TODO: serialize payload, sign with HMAC, POST with retries on a queue.
        throw new \LogicException('Not implemented');
    }
}
