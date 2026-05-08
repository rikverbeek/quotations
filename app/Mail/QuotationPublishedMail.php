<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Phase 0: simple text mailable. Phase 1 swaps to a Markdown template
 * with the rendered PDF as an attachment.
 */
class QuotationPublishedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Quotation $quotation,
        public readonly string $publicUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Quotation ' . $this->quotation->uuid . ' is ready',
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: nl2br(e(
            "Your quotation {$this->quotation->uuid} is ready.\n\n"
            . "View it here: {$this->publicUrl}\n\n"
            . 'Total: ' . $this->quotation->grand_total
        )));
    }
}
