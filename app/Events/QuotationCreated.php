<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Quotation;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired after a new RFQ or admin-created draft is persisted. */
final class QuotationCreated
{
    use Dispatchable;

    public function __construct(public readonly Quotation $quotation) {}
}
