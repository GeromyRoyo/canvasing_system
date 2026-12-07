<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;
use App\Support\Permissions;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::SUPPLIERS_VIEW);
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->can(Permissions::SUPPLIERS_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::SUPPLIERS_CREATE);
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can(Permissions::SUPPLIERS_EDIT);
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->can(Permissions::SUPPLIERS_EDIT);
    }

    public function accredit(User $user, Supplier $supplier): bool
    {
        return $user->can(Permissions::SUPPLIERS_ACCREDIT);
    }
}
