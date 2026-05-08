<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Quotation;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\View;

/**
 * Renders a Quotation to a presentation format for email + customer download.
 *
 * Phase 0: returns the rendered HTML produced by the Blade template.
 * Phase 1: swap to spatie/laravel-pdf (or browsershot) to produce a real
 * PDF binary. Callers receive a string either way.
 */
class QuotationPdfService
{
    public function __construct(private readonly ?ViewFactory $views = null) {}

    /**
     * Returns the rendered representation. Phase 0: HTML string.
     * Phase 1: swap to a binary PDF blob without breaking callers.
     */
    public function render(Quotation $quotation): string
    {
        $factory = $this->views ?? View::getFacadeRoot();

        return $factory->make('quotations.pdf', [
            'quotation' => $quotation->loadMissing(['products.attributes', 'contact']),
        ])->render();
    }

    public function contentType(): string
    {
        // Phase 1: swap to 'application/pdf'.
        return 'text/html';
    }

    /**
     * Persists the rendered output to storage and returns the disk path.
     * Phase 0: caller-side responsibility — kept as TODO until needed.
     */
    public function store(Quotation $quotation): string
    {
        // Phase 1: write render() to Storage::disk('quotations').
        return '';
    }
}
