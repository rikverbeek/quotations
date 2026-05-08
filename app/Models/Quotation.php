<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Quotation aggregate root.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $customer_id
 * @property int|null $admin_id
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $published_at
 * @property \Illuminate\Support\Carbon|null $accepted_at
 * @property \Illuminate\Support\Carbon|null $converted_at
 * @property \Illuminate\Support\Carbon|null $expired_at
 * @property string|null $order_id
 * @property string|null $note
 */
class Quotation extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'request_for_quotation_id',
        'customer_id',
        'admin_id',
        'language_id',
        'currency_id',
        'customer_group_id',
        'market_id',
        'status',
        'expires_at',
        'published_at',
        'accepted_at',
        'converted_at',
        'expired_at',
        'subtotal',
        'tax_total',
        'grand_total',
        'order_id',
        'note',
    ];

    protected $casts = [
        'expires_at' => 'date',
        'published_at' => 'datetime',
        'accepted_at' => 'datetime',
        'converted_at' => 'datetime',
        'expired_at' => 'datetime',
        'subtotal' => 'decimal:4',
        'tax_total' => 'decimal:4',
        'grand_total' => 'decimal:4',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(QuotationProduct::class);
    }

    public function contact(): HasOne
    {
        return $this->hasOne(QuotationContact::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(QuotationStatusLog::class);
    }
}
