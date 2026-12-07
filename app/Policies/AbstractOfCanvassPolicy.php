<?php

namespace App\Policies;

use App\Enums\AbstractStatus;
use App\Models\AbstractOfCanvass;
use App\Models\User;
use App\Support\Permissions;

class AbstractOfCanvassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::ABSTRACTS_VIEW);
    }

    public function view(User $user, AbstractOfCanvass $abstract): bool
    {
        return $user->can(Permissions::ABSTRACTS_VIEW);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::ABSTRACTS_CREATE);
    }

    public function update(User $user, AbstractOfCanvass $abstract): bool
    {
        return $user->can(Permissions::ABSTRACTS_EDIT)
            && $abstract->status === AbstractStatus::Draft;
    }

    public function submit(User $user, AbstractOfCanvass $abstract): bool
    {
        return $user->can(Permissions::ABSTRACTS_SUBMIT)
            && $abstract->status === AbstractStatus::Draft;
    }

    public function delete(User $user, AbstractOfCanvass $abstract): bool
    {
        return $this->update($user, $abstract);
    }
}
