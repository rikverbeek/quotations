<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Quotation aggregate root.
 *
 * Mirrors the legacy `quotations` table from sba_developer/_sba.sql, but
 * extended for standalone-service shape:
 *   - `uuid` is the public identifier surfaced via REST.
 *   - `status` is denormalised here for fast filtering (the historical
 *     `quotation_status_logs` table remains the audit trail).
 *   - Monetary totals are recomputed on save via QuotationService.
 *
 * @property string $uuid
 * @property int|null $customer_id
 * @property int|null $admin_id
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $expires_at
 */
class Quotation extends Model
{
    use HasFactory;
    use HasUuids;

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
        'subtotal',
        'tax_total',
        'grand_total',
    ];

    protected $casts = [
        'expires_at' => 'date',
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
