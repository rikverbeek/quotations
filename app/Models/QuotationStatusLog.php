<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit trail of status transitions for a Quotation.
 * Written by LogQuotationStatusChange listener.
 */
class QuotationStatusLog extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'quotation_id',
        'customer_id',
        'admin_id',
        'status_id',
        'from_status',
        'to_status',
        'note',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }
}
