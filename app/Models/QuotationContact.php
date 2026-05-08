<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contact details captured on a Quotation (supports anonymous RFQ flow
 * where a guest submits a request without an account).
 */
class QuotationContact extends Model
{
    protected $fillable = [
        'quotation_id',
        'email_address',
        'first_name',
        'last_name',
        'company_name',
        'phone_number',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }
}
