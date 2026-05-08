<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Quotation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read-side query service. Kept separate from QuotationService so the
 * read model can be optimised (cached, projected, or backed by a
 * separate read store) without touching the write path.
 */
class QuotationQueryService
{
    /**
     * @param  array<string,mixed>  $filters  customer_id, status, expires_before, market_id, search...
     */
    public function paginate(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        // TODO: build query from filters with sane defaults and ACL scoping.
        throw new \LogicException('Not implemented');
    }

    public function findByUuid(string $uuid): ?Quotation
    {
        // TODO: eager-load products + contact + statusLogs.
        throw new \LogicException('Not implemented');
    }

    /** @return Collection<int, Quotation> */
    public function findExpiring(int $withinDays = 7): Collection
    {
        // TODO: status = published AND expires_at within window.
        throw new \LogicException('Not implemented');
    }
}
