<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Quotation;
use App\Repositories\QuotationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Read-side query service. Held separate from QuotationService so the
 * read model can be optimised (cached / projected) without touching the
 * write path.
 */
class QuotationQueryService
{
    public function __construct(private readonly QuotationRepository $repository) {}

    /**
     * @param  array<string,mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 25, ?int $callerCustomerId = null): LengthAwarePaginator
    {
        return $this->repository->paginateForCaller($filters, $perPage, $callerCustomerId);
    }

    public function findByUuid(string $uuid): ?Quotation
    {
        return $this->repository->findByUuidWithRelations($uuid);
    }

    /** @return Collection<int, Quotation> */
    public function findExpiring(int $withinDays = 7): Collection
    {
        return $this->repository->expiringBefore(Carbon::now()->addDays($withinDays));
    }
}
