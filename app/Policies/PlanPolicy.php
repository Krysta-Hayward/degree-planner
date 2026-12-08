<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who can change a course on a program map
 */

class PlanPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Plan $plan): bool
    {
        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     * Only the student who owns the plan can move it.
     */
    public function update(User $user, Plan $plan): bool
    {
        return (int) $plan->student === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     * Only the student who owns the plan can remove it.
     */
    public function delete(User $user, Plan $plan): bool
    {
        return (int) $plan->student === $user->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Plan $plan): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Plan $plan): bool
    {
        return false;
    }
}
