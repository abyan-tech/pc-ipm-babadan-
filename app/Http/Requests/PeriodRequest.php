<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('periods.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'start_year' => ['required', 'integer', 'min:1900', 'max:9999'],
            'end_year' => ['required', 'integer', 'gte:start_year', 'min:1900', 'max:9999'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_year.gte' => 'Tahun selesai harus sama dengan atau setelah tahun mulai.',
        ];
    }
}
