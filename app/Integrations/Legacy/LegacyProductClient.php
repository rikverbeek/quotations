<?php

declare(strict_types=1);

namespace App\Integrations\Legacy;

/**
 * Product catalogue lookup against the legacy SBA storefront.
 *
 * Phase 0: interface only — `quotation_products` snapshots model/name/price
 * at insert time so the service does not need a live catalogue.
 * Phase 1: an HTTP-backed implementation will hydrate snapshot fields
 * during create / update if the caller did not supply them.
 */
interface LegacyProductClient
{
    /**
     * @return array{id:int, model:string, name:string, price:float}|null
     */
    public function find(int $productId): ?array;
}
