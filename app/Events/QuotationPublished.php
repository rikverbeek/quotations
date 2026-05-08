<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Quotation;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired when a quotation transitions draft -> published (sent to customer). */
final class QuotationPublished
{
    use Dispatchable;

    public function __construct(
        public readonly Quotation $quotation,
        public readonly string $publicUrl,
    ) {}
}
