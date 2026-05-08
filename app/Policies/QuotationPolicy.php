<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;

/**
 * Authorization rules for Quotation actions.
 *
 * The "User" abstraction is intentionally generic — in the extracted
 * service this is the JWT principal (customer or admin); in the
 * monolith integration it maps to cadre's customer/admin models.
 */
class QuotationPolicy
{
    public function view(User $user, Quotation $quotation): bool
    {
        // TODO: customer can view own; admin can view all in their market.
        return false;
    }

    public function update(User $user, Quotation $quotation): bool
    {
        // TODO: only admin/sales, only while status in (draft, published).
        return false;
    }

    public function publish(User $user, Quotation $quotation): bool
    {
        return false; // TODO
    }

    public function accept(User $user, Quotation $quotation): bool
    {
        // TODO: customer who owns it OR signed-token bearer with 'accept' scope.
        return false;
    }

    public function convert(User $user, Quotation $quotation): bool
    {
        return false; // TODO
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        return false; // TODO
    }
}
