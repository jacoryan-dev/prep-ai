<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Simulation extends Model
{
    protected $fillable = ['user_id', 'notice_id', 'request_key', 'configuration', 'total', 'duration'];

    protected function casts(): array
    {
        return ['configuration' => 'array'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(SimulationQuestion::class)->orderBy('position');
    }

    public function attempt(): HasOne
    {
        return $this->hasOne(Attempt::class);
    }
}
