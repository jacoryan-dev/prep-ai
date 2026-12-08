<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Result extends Model
{
    protected $fillable = ['status', 'metrics'];

    protected function casts(): array
    {
        return ['metrics' => 'array'];
    }
}
