<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimulationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'notice_id' => ['required', 'integer', 'exists:notices,id'],
            'subject_ids' => ['required', 'array', 'list', 'min:1'],
            'subject_ids.*' => ['required', 'integer', 'distinct'],
            'total' => [$this->isMethod('POST') ? 'required' : 'nullable', 'integer', 'between:1,100'],
            'request_key' => [$this->isMethod('POST') ? 'required' : 'nullable', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return ['notice_id' => 'edital', 'subject_ids' => 'matérias', 'total' => 'quantidade de questões'];
    }
}
