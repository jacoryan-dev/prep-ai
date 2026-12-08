<?php

namespace App\Http\Requests;

use App\Models\Competition;
use App\Models\Notice;
use App\Models\ReferencePaper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogRequest extends FormRequest
{
    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'saveCompetition' => [
                'name' => ['required', 'string', 'max:140', Rule::unique(Competition::class)
                    ->where('court', $this->input('court'))->ignore($this->route('competition')?->id)],
                'court' => ['required', 'string', 'max:80'],
                'demo' => ['required', 'boolean'],
            ],
            'saveSubject' => ['name' => ['required', 'string', 'max:120', 'unique:subjects,name']],
            'saveNotice', 'updateNotice' => [
                'title' => ['required', 'string', 'max:140', Rule::unique(Notice::class)
                    ->where('competition_id', $this->route('competition')?->id ?? $this->route('notice')->competition_id)
                    ->where('year', $this->input('year'))->ignore($this->route('notice')?->id)],
                'position' => ['required', 'string', 'max:120'],
                'board' => ['required', 'string', 'max:120'],
                'year' => ['required', 'integer', 'between:1900,2100'],
                'reference_minutes' => ['required', 'integer', 'between:1,1440'],
                'reference_total' => ['required', 'integer', 'between:1,1000'],
                'subject_ids' => ['required', 'array', 'list', 'min:1'],
                'subject_ids.*' => ['required', 'integer', 'distinct', 'exists:subjects,id'],
            ],
            'savePaper', 'updatePaper' => [
                'title' => ['required', 'string', 'max:140', Rule::unique(ReferencePaper::class)
                    ->where('notice_id', $this->route('notice')?->id ?? $this->route('paper')->notice_id)
                    ->ignore($this->route('paper')?->id)],
                'source' => ['nullable', 'string', 'max:500'],
            ],
            'saveQuestion', 'updateQuestion' => [
                'subject_id' => ['nullable', 'integer'],
                'topic' => ['nullable', 'string', 'max:120'],
                'statement' => ['nullable', 'string', 'max:8000'],
                'explanation' => ['nullable', 'string', 'max:8000'],
                'options' => ['present', 'array', 'list', 'max:8'],
                'options.*' => ['nullable', 'string', 'max:2000'],
                'correct_position' => ['nullable', 'integer', 'between:1,8'],
                'active' => ['required', 'boolean'],
            ],
        };
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome', 'court' => 'tribunal', 'title' => 'título', 'position' => 'cargo',
            'board' => 'banca', 'year' => 'ano', 'reference_minutes' => 'duração da prova',
            'reference_total' => 'total de questões da prova', 'subject_ids' => 'matérias',
            'subject_id' => 'matéria', 'topic' => 'assunto', 'statement' => 'enunciado',
            'explanation' => 'explicação', 'options.*' => 'alternativa', 'options' => 'alternativas',
            'correct_position' => 'gabarito', 'source' => 'origem',
        ];
    }
}
