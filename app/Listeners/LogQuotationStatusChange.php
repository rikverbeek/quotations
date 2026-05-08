<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\QuotationStatusChanged;
use App\Models\QuotationStatusLog;

/** Append-only audit logger for status transitions. */
class LogQuotationStatusChange
{
    public function handle(QuotationStatusChanged $event): void
    {
        QuotationStatusLog::create([
            'quotation_id' => $event->quotation->id,
            'from_status' => $event->fromStatus,
            'to_status' => $event->toStatus,
            'status_id' => 0, // TODO: map to legacy numeric status_id when promoting back to monolith.
        ]);
    }
}
