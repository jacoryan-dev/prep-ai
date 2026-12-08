<?php

namespace App\Policies;

use App\Models\Simulation;
use App\Models\User;

class SimulationPolicy
{
    public function view(User $user, Simulation $simulation): bool
    {
        return $user->role === 'candidate' && $simulation->user_id === $user->id;
    }
}
