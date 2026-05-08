<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Line item on a Quotation.
 *
 * Note: `product_id` references the Products bounded context. In the
 * extracted-service state this becomes a foreign-id only — we cache
 * `product_model` and `product_name` so the quotation remains renderable
 * even if the upstream product is deleted.
 */
class QuotationProduct extends Model
{
    protected $fillable = [
        'quotation_id',
        'product_id',
        'product_model',
        'product_name',
        'quantity',
        'price',
        'discount_percent',
        'comment',
    ];

    protected $casts = [
        'price' => 'decimal:4',
        'quantity' => 'integer',
        'discount_percent' => 'integer',
    ];

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(QuotationProductAttribute::class);
    }
}
