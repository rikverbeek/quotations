<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Quotation;
use Illuminate\Foundation\Events\Dispatchable;

/** Fired when the scheduled expiry sweeper transitions a quotation to 'expired'. */
final class QuotationExpired
{
    use Dispatchable;

    public function __construct(public readonly Quotation $quotation) {}
}
