<?php

namespace App\Http\Requests;

use App\Models\ProgramKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramKerjaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['published' => $this->boolean('published')]);
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('programs.manage') ?? false;
    }

    public function rules(): array
    {
        $program = $this->route('program_kerja');
        $periodId = $this->input('period_id')
            ?? ($program instanceof ProgramKerja ? $program->period_id : null);

        return [
            'period_id' => $this->isMethod('post')
                ? ['required', 'integer', Rule::exists('periods', 'id')]
                : ['prohibited'],
            'bidang_id' => [
                'required',
                'integer',
                Rule::exists('bidangs', 'id')
                    ->where(fn ($query) => $query->where('period_id', $periodId ?? 0)),
            ],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:10000'],
            'goals' => ['nullable', 'string', 'max:5000'],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(['planned', 'in_progress', 'completed', 'not_implemented'])],
            'published' => ['required', 'boolean'],
            'documentation' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
