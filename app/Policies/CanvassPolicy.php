<?php

namespace App\Policies;

use App\Models\Canvass;
use App\Models\User;

class CanvassPolicy
{
    /**
     * Heads can review every canvass; members only their own.
     */
    public function view(User $user, Canvass $canvass): bool
    {
        return $user->isHead() || $canvass->isOwnedBy($user);
    }

    /**
     * Only members produce canvasses; heads review them.
     */
    public function create(User $user): bool
    {
        return $user->isMember();
    }

    /**
     * A head may decide a pending canvass, but never their own submission.
     */
    public function approve(User $user, Canvass $canvass): bool
    {
        return $user->isHead()
            && ! $canvass->isOwnedBy($user)
            && $canvass->isPending();
    }
}
