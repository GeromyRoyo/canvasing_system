<?php

namespace App\Policies;

use App\Enums\PurchaseRequestStatus;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Support\Permissions;

class PurchaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny([
            Permissions::PURCHASE_REQUESTS_VIEW_OWN,
            Permissions::PURCHASE_REQUESTS_VIEW_ALL,
        ]);
    }

    public function view(User $user, PurchaseRequest $request): bool
    {
        return $user->can(Permissions::PURCHASE_REQUESTS_VIEW_ALL)
            || ($user->can(Permissions::PURCHASE_REQUESTS_VIEW_OWN)
                && $request->requestor_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::PURCHASE_REQUESTS_CREATE);
    }

    public function update(User $user, PurchaseRequest $request): bool
    {
        return $user->can(Permissions::PURCHASE_REQUESTS_EDIT)
            && $request->requestor_id === $user->id
            && $request->status === PurchaseRequestStatus::Draft;
    }

    public function delete(User $user, PurchaseRequest $request): bool
    {
        return $this->update($user, $request);
    }

    public function submit(User $user, PurchaseRequest $request): bool
    {
        return $user->can(Permissions::PURCHASE_REQUESTS_SUBMIT)
            && $request->requestor_id === $user->id
            && $request->status === PurchaseRequestStatus::Draft;
    }

    public function approve(User $user, PurchaseRequest $request): bool
    {
        return $user->can(Permissions::PURCHASE_REQUESTS_APPROVE)
            && $request->requestor_id !== $user->id
            && in_array($request->status, [
                PurchaseRequestStatus::Submitted,
                PurchaseRequestStatus::Pending,
            ], true);
    }
}
