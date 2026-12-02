<?php

namespace App\Policies;

use App\Models\HelpResponse;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class HelpResponsePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool { return $user->isAdmin(); }
    public function view(User $user, HelpResponse $helpResponse): bool { return $user->isAdmin() || $user->id === $helpResponse->user_id || $user->id === $helpResponse->request->user_id; }
    public function create(User $user): bool { return true; }
    public function update(User $user, HelpResponse $helpResponse): bool { return $user->isAdmin() || $user->id === $helpResponse->user_id; }
    public function delete(User $user, HelpResponse $helpResponse): bool { return $user->isAdmin() || $user->id === $helpResponse->user_id; }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, HelpResponse $helpResponse): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, HelpResponse $helpResponse): bool
    {
        return false;
    }
}
