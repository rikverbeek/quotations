<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Quotation;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired on every status transition (audit + downstream subscribers). */
final class QuotationStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Quotation $quotation,
        public readonly string $fromStatus,
        public readonly string $toStatus,
    ) {}
}
