<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Quotation;

/**
 * Renders a Quotation to PDF for email + customer download.
 * Delegates to a renderer (dompdf / browsershot / external service)
 * picked by config so we can swap implementations.
 */
class QuotationPdfService
{
    /** Returns a binary PDF blob. */
    public function render(Quotation $quotation): string
    {
        // TODO: load Blade template, hydrate, render via configured driver.
        throw new \LogicException('Not implemented');
    }

    /** Persists the rendered PDF to storage and returns the disk path. */
    public function store(Quotation $quotation): string
    {
        // TODO: render() then put into Storage::disk('quotations').
        throw new \LogicException('Not implemented');
    }
}
