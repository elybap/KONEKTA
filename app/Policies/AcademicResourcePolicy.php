<?php

namespace App\Policies;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AcademicResourcePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, AcademicResource $academicResource): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, AcademicResource $academicResource): bool { return $user->isAdmin() || $user->id === $academicResource->user_id; }
    public function delete(User $user, AcademicResource $academicResource): bool { return $user->isAdmin() || $user->id === $academicResource->user_id; }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, AcademicResource $academicResource): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, AcademicResource $academicResource): bool
    {
        return false;
    }
}
