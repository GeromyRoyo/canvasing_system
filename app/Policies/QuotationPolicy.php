<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;
use App\Support\Permissions;

class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::QUOTATIONS_VIEW);
    }

    public function view(User $user, Quotation $quotation): bool
    {
        if (! $user->can(Permissions::QUOTATIONS_VIEW)) {
            return false;
        }

        return $user->can(Permissions::QUOTATIONS_VIEW_ALL)
            || $quotation->supplier_id === $user->supplier_id
            || $quotation->submitted_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::QUOTATIONS_CREATE);
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return $user->can(Permissions::QUOTATIONS_EDIT)
            && $this->view($user, $quotation);
    }

    public function submit(User $user, Quotation $quotation): bool
    {
        return $user->can(Permissions::QUOTATIONS_SUBMIT)
            && $this->view($user, $quotation);
    }

    public function delete(User $user, Quotation $quotation): bool
    {
        return $this->update($user, $quotation);
    }
}
