<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimulationQuestion extends Model
{
    protected $fillable = ['question_id', 'position', 'snapshot'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }
}
