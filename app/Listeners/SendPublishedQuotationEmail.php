<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\QuotationPublished;

/**
 * Renders the quotation PDF and sends it to the customer contact.
 * Queued so the API response is not blocked by mail + PDF rendering.
 */
class SendPublishedQuotationEmail
{
    public function handle(QuotationPublished $event): void
    {
        // TODO: pdf->render(), Mail::to($contact)->send(new QuotationPublishedMail(...)).
        throw new \LogicException('Not implemented');
    }
}
