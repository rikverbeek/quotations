<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Quotation;
use Illuminate\Database\Eloquent\Collection;

/**
 * Thin persistence boundary. In the monolith-module phase this wraps
 * cadre's existing repositories; in the extracted-service phase it
 * targets the service's own DB. Either way the service layer talks
 * only to this contract — keeping the swap cheap.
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
}
