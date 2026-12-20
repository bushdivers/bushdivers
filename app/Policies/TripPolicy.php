<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;

/** A trip is private to the pilot who planned it. */
class TripPolicy
{
    public function view(User $user, Trip $trip): bool
    {
        return (int) $trip->user_id === $user->id;
    }

    public function update(User $user, Trip $trip): bool
    {
        return (int) $trip->user_id === $user->id;
    }

    public function delete(User $user, Trip $trip): bool
    {
        return (int) $trip->user_id === $user->id;
    }
}
