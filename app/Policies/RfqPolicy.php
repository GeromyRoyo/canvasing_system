<?php

namespace App\Policies;

use App\Models\Rfq;
use App\Models\User;
use App\Support\Permissions;

class RfqPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::RFQS_VIEW);
    }

    public function view(User $user, Rfq $rfq): bool
    {
        if (! $user->can(Permissions::RFQS_VIEW)) {
            return false;
        }

        // Buyers and administrators can review every RFQ. Vendors may only
        // open RFQs addressed to their own supplier account.
        if ($user->can(Permissions::RFQS_CREATE)) {
            return true;
        }

        return $rfq->suppliers()
            ->whereHas('supplier', fn ($query) => $query
                ->whereHas('users', fn ($query) => $query->whereKey($user->id)))
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::RFQS_CREATE);
    }

    public function update(User $user, Rfq $rfq): bool
    {
        return $user->can(Permissions::RFQS_EDIT) && $rfq->status->value === 'draft';
    }

    public function send(User $user, Rfq $rfq): bool
    {
        return $user->can(Permissions::RFQS_SEND) && $rfq->status->value === 'draft';
    }

    public function delete(User $user, Rfq $rfq): bool
    {
        return $user->can(Permissions::RFQS_EDIT) && $rfq->status->value === 'draft';
    }
}
