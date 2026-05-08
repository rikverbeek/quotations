<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Configurable-product option snapshot captured per line item
 * (e.g. size = XL, colour = red, custom engraving text).
 */
class QuotationProductAttribute extends Model
{
    protected $fillable = [
        'quotation_product_id',
        'product_option_id',
        'product_option',
        'product_option_value_id',
        'product_option_value',
        'product_option_value_comment',
        'price',
        'price_prefix',
    ];

    protected $casts = [
        'price' => 'decimal:4',
    ];

    public function quotationProduct(): BelongsTo
    {
        return $this->belongsTo(QuotationProduct::class);
    }
}
