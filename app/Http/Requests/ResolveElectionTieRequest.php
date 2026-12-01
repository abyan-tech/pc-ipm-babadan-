<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class ResolveElectionTieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Superadmin) ?? false;
    }

    public function rules(): array
    {
        return [
            'candidate_ids' => ['required', 'array', 'min:1'],
            'candidate_ids.*' => ['required', 'integer', 'distinct', 'exists:candidates,id'],
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }
}
