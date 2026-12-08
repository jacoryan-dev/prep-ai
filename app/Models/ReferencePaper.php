<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferencePaper extends Model
{
    protected $fillable = ['notice_id', 'title', 'source'];

    public function notice(): BelongsTo
    {
        return $this->belongsTo(Notice::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
