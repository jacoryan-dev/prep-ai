<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = ['reference_paper_id', 'subject_id', 'topic', 'statement', 'correct_position', 'explanation', 'active', 'seed_key'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'correct_position' => 'integer'];
    }

    public function referencePaper(): BelongsTo
    {
        return $this->belongsTo(ReferencePaper::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function alternatives(): HasMany
    {
        return $this->hasMany(Alternative::class)->orderBy('position');
    }
}
