<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    protected $fillable = ['name', 'court', 'demo'];

    protected function casts(): array
    {
        return ['demo' => 'boolean'];
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }
}
