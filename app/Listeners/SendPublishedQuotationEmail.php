<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\QuotationPublished;
use App\Mail\QuotationPublishedMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the published-quotation email to the captured contact.
 *
 * Phase 0: uses a minimal Mailable with the configured MAIL_MAILER
 * (defaults to `log` in local dev so the rendered email lands in
 * storage/logs).
 * Phase 1: swap to a Markdown Mailable that includes the rendered PDF.
 */
class SendPublishedQuotationEmail
{
    public function handle(QuotationPublished $event): void
    {
        $quotation = $event->quotation->loadMissing('contact');
        $email = $quotation->contact?->email_address;

        if (! $email) {
            Log::info('Quotation published with no contact email; skipping mail.', [
                'quotation_uuid' => $quotation->uuid,
            ]);
            return;
        }

        Mail::to($email)->send(new QuotationPublishedMail($quotation, $event->publicUrl));
    }
}

