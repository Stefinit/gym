<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workout;

class WorkoutPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Both users may view each other's workouts (partner view is read-only).
     */
    public function view(User $user, Workout $workout): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Workout $workout): bool
    {
        return $workout->user_id === $user->id;
    }

    public function delete(User $user, Workout $workout): bool
    {
        return $workout->user_id === $user->id;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, Workout $workout): bool
    {
        return $workout->user_id === $user->id;
    }

    public function forceDelete(User $user, Workout $workout): bool
    {
        return $workout->user_id === $user->id;
    }
}
