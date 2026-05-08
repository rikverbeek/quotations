<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Inbound payload for POST /api/quotations/{uuid}/convert — converts an
 * accepted quotation into an order (delegated to the Orders service).
 */
final class ConvertToOrderDTO
{
    public function __construct(
        public readonly ?int $shippingAddressId = null,
        public readonly ?int $billingAddressId = null,
        public readonly ?string $paymentMethod = null,
        public readonly ?string $shippingMethod = null,
        public readonly ?string $customerNote = null,
    ) {}
}
