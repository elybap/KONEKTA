<?php

namespace App\Policies;

use App\Models\FeedbackMessage;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FeedbackMessagePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool { return $user->isAdmin(); }
    public function view(User $user, FeedbackMessage $feedbackMessage): bool { return $user->isAdmin(); }
    public function create(User $user): bool { return true; }
    public function update(User $user, FeedbackMessage $feedbackMessage): bool { return $user->isAdmin(); }
    public function delete(User $user, FeedbackMessage $feedbackMessage): bool { return $user->isAdmin(); }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, FeedbackMessage $feedbackMessage): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, FeedbackMessage $feedbackMessage): bool
    {
        return false;
    }
}
