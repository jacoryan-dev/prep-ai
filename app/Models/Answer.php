<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    protected $fillable = ['simulation_question_id', 'choice'];

    public $incrementing = false;

    protected function casts(): array
    {
        return ['choice' => 'integer'];
    }
}
