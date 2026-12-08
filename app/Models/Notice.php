<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notice extends Model
{
    protected $fillable = ['competition_id', 'title', 'position', 'board', 'year', 'reference_minutes', 'reference_total', 'scoring'];

    protected function casts(): array
    {
        return ['scoring' => 'array'];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class);
    }

    public function referencePapers(): HasMany
    {
        return $this->hasMany(ReferencePaper::class);
    }
}
