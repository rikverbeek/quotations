<?php

declare(strict_types=1);

namespace App\Integrations\Legacy;

/**
 * Customer profile lookup against the legacy SBA storefront.
 *
 * Phase 0: interface only — no concrete implementation. The Quotation
 * service is fully functional without it because customer fields are
 * either supplied by the caller (anonymous RFQ) or kept opaque (just
 * the FK column).
 *
 * Phase 1: a `HttpLegacyCustomerClient` implementation that calls the
 * legacy `customers` REST surface, with a circuit breaker and a
 * per-process cache.
 */
interface LegacyCustomerClient
{
    /**
     * @return array{id:int, email:string, name:string, market_id:?int, customer_group_id:?int}|null
     */
    public function find(int $customerId): ?array;
}
