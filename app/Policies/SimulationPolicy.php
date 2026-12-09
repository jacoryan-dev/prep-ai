<?php

namespace App\Policies;

use App\Models\Simulation;
use App\Models\User;

class SimulationPolicy
{
    public function view(User $user, Simulation $simulation): bool
    {
        // Each person, candidate or admin, only sees their own simulations.
        return $user->hasRole('candidate') && $simulation->user_id === $user->id;
    }
}
