<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Permissions;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::PURCHASE_ORDERS_VIEW);
    }

    public function view(User $user, PurchaseOrder $order): bool
    {
        return $user->can(Permissions::PURCHASE_ORDERS_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::PURCHASE_ORDERS_CREATE);
    }

    public function issue(User $user, PurchaseOrder $order): bool
    {
        return $user->can(Permissions::PURCHASE_ORDERS_CREATE);
    }

    public function print(User $user, PurchaseOrder $order): bool
    {
        return $user->can(Permissions::PURCHASE_ORDERS_PRINT);
    }
}
