<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ElectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('elections.manage') ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'max_selections' => ['required', 'integer', 'min:1', 'max:255'],
            'winner_count' => ['required', 'integer', 'min:1', 'max:255'],
            'candidate_ids' => ['required', 'array', 'min:1'],
            'candidate_ids.*' => ['required', 'integer', 'distinct', 'exists:candidates,id'],
        ];

        if ($this->route('election') === null) {
            $rules['musycab_id'] = ['required', 'integer', 'exists:musycabs,id'];
        }

        return $rules;
    }
}
