<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;

/**
 * Authorization rules for Quotation actions.
 *
 * Phase 0: permissive defaults — any authenticated user can read; only
 * users flagged `is_admin` (presence of an `is_admin = true` column) can
 * mutate. The intent is to keep the standalone service usable end-to-end
 * without an admin UI in the same repo.
 *
 * Phase 1: tighten to ownership rules + market scoping.
 */
class QuotationPolicy
{
    public function view(User $user, Quotation $quotation): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }
        return $quotation->customer_id === $user->id || $quotation->customer_id === null;
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return $this->isAdmin($user)
            && in_array($quotation->status, ['draft', 'published'], true);
    }

    public function publish(User $user, Quotation $quotation): bool
    {
        return $this->isAdmin($user) && $quotation->status === 'draft';
    }

    public function accept(User $user, Quotation $quotation): bool
    {
        return $quotation->status === 'published'
            && ($this->isAdmin($user) || $quotation->customer_id === $user->id);
    }

    public function convert(User $user, Quotation $quotation): bool
    {
        return $quotation->status === 'accepted';
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return (bool) ($user->is_admin ?? false) || $user->tokenCan('admin');
    }
}
