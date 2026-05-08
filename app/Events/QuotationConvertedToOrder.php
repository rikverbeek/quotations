<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Quotation;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after the Orders service confirms order creation from this quotation. */
final class QuotationConvertedToOrder
{
    use Dispatchable;

    public function __construct(
        public readonly Quotation $quotation,
        public readonly string $orderId,
    ) {}
}
