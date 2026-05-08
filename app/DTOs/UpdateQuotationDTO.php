<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Inbound payload for PATCH /api/quotations/{uuid} — admin/sales editing
 * a draft quotation before publishing.
 */
final class UpdateQuotationDTO
{
    /**
     * @param  list<array{id?:int, product_id:int, quantity:int, price?:float, discount_percent?:int, comment?:string|null}>|null  $lines
     */
    public function __construct(
        public readonly ?array $lines = null,
        public readonly ?string $expiresAt = null,
        public readonly ?int $currencyId = null,
        public readonly ?string $note = null,
        public readonly ?string $status = null,
    ) {}
}
