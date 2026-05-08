<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Inbound payload for POST /api/quotations/request — anonymous or
 * authenticated customer requesting a quote for a basket of products.
 */
final class CreateRequestForQuotationDTO
{
    /**
     * @param  list<array{product_id:int, quantity:int, comment?:string|null, attributes?:array<int,mixed>}>  $lines
     * @param  array{email_address:string, first_name?:string|null, last_name?:string|null, company_name?:string|null, phone_number?:string|null}  $contact
     */
    public function __construct(
        public readonly array $lines,
        public readonly array $contact,
        public readonly ?int $customerId = null,
        public readonly ?int $languageId = null,
        public readonly ?int $currencyId = null,
        public readonly ?int $marketId = null,
        public readonly ?string $note = null,
    ) {}
}
