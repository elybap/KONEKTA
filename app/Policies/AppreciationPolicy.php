<?php

namespace App\Policies;

use App\Models\Appreciation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AppreciationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool { return $user->isAdmin(); }
    public function view(User $user, Appreciation $appreciation): bool { return $user->isAdmin() || $user->id === $appreciation->recipient_id || $user->id === $appreciation->sender_id; }
    public function create(User $user): bool { return true; }
    public function update(User $user, Appreciation $appreciation): bool { return $user->isAdmin(); }
    public function delete(User $user, Appreciation $appreciation): bool { return $user->isAdmin(); }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Appreciation $appreciation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Appreciation $appreciation): bool
    {
        return false;
    }
}
