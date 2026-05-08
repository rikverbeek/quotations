<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\ConvertToOrderDTO;
use App\DTOs\CreateRequestForQuotationDTO;
use App\DTOs\UpdateQuotationDTO;
use App\Models\Quotation;

/**
 * Write-side application service for Quotation lifecycle.
 *
 * Owns transitions between RFQ -> draft -> published -> accepted ->
 * converted/expired/withdrawn. Emits domain events on every transition.
 */
class QuotationService
{
    public function createFromRequest(CreateRequestForQuotationDTO $dto): Quotation
    {
        // TODO: persist quotation + contact + product lines, dispatch QuotationCreated.
        throw new \LogicException('Not implemented');
    }

    public function update(Quotation $quotation, UpdateQuotationDTO $dto): Quotation
    {
        // TODO: update fields, recompute totals, log status delta if changed.
        throw new \LogicException('Not implemented');
    }

    public function publish(Quotation $quotation): Quotation
    {
        // TODO: validate, transition status -> 'published', dispatch QuotationPublished.
        throw new \LogicException('Not implemented');
    }

    public function accept(Quotation $quotation, ?int $acceptedByCustomerId = null): Quotation
    {
        // TODO: signed-token gated; transitions to 'accepted', emits event.
        throw new \LogicException('Not implemented');
    }

    public function convertToOrder(Quotation $quotation, ConvertToOrderDTO $dto): string
    {
        // TODO: call Orders service (or write to shared schema), record in
        // quotations_to_orders, dispatch QuotationConvertedToOrder, return order id.
        throw new \LogicException('Not implemented');
    }

    public function expire(Quotation $quotation): Quotation
    {
        // TODO: transition to 'expired', emit QuotationExpired.
        throw new \LogicException('Not implemented');
    }

    public function delete(Quotation $quotation): void
    {
        // TODO: soft-delete or full-delete depending on policy.
        throw new \LogicException('Not implemented');
    }
}
