<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMusycabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('musycab.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'venue' => ['nullable', 'string', 'max:180'],
            'starts_at' => ['nullable', 'required_with:ends_at', 'date'],
            'ends_at' => ['nullable', 'required_with:starts_at', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', 'in:planned,ongoing,completed'],
        ];
    }
}
