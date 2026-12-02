<?php

namespace App\Policies;

use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class HelpRequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, HelpRequest $helpRequest): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, HelpRequest $helpRequest): bool { return $user->isAdmin() || $user->id === $helpRequest->user_id; }
    public function delete(User $user, HelpRequest $helpRequest): bool { return $user->isAdmin() || $user->id === $helpRequest->user_id; }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, HelpRequest $helpRequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, HelpRequest $helpRequest): bool
    {
        return false;
    }
}
