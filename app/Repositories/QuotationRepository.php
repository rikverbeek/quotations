<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Quotation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Persistence boundary for Quotation reads. The service layer goes
 * through this contract so the storage backend can be swapped without
 * touching domain code.
 */
class QuotationRepository
{
    public function find(int $id): ?Quotation
    {
        return Quotation::find($id);
    }

    public function findByUuid(string $uuid): ?Quotation
    {
        return Quotation::where('uuid', $uuid)->first();
    }

    public function findByUuidWithRelations(string $uuid): ?Quotation
    {
        return Quotation::with(['products.attributes', 'contact', 'statusLogs'])
            ->where('uuid', $uuid)
            ->first();
    }

    public function save(Quotation $quotation): Quotation
    {
        $quotation->save();

        return $quotation;
    }

    /** @return Collection<int, Quotation> */
    public function expiringBefore(\DateTimeInterface $cutoff): Collection
    {
        return Quotation::where('status', 'published')
            ->where('expires_at', '<=', $cutoff)
            ->get();
    }

    /**
     * @param  array<string,mixed>  $filters
     */
    public function paginateForCaller(array $filters, int $perPage = 25, ?int $customerId = null): LengthAwarePaginator
    {
        $query = Quotation::query()
            ->with(['products', 'contact'])
            ->orderByDesc('created_at');

        if ($customerId !== null) {
            $query->where('customer_id', $customerId);
        } elseif (! empty($filters['customer_id'])) {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['market_id'])) {
            $query->where('market_id', (int) $filters['market_id']);
        }

        if (! empty($filters['expires_before'])) {
            $query->where('expires_at', '<=', (string) $filters['expires_before']);
        }

        if (! empty($filters['search'])) {
            $term = '%' . trim((string) $filters['search']) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('uuid', 'like', $term)
                    ->orWhereHas('contact', fn ($c) => $c->where('email_address', 'like', $term)
                        ->orWhere('company_name', 'like', $term));
            });
        }

        return $query->paginate($perPage);
    }
}
