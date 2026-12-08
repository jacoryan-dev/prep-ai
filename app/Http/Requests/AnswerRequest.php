<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('simulation'));
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer'],
            'choice' => ['present', 'nullable', 'integer', 'between:1,8'],
        ];
    }
}
