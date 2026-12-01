<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class SetOperatorPermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Superadmin) ?? false;
    }

    public function rules(): array
    {
        return [
            'effect' => ['required', 'in:allow,deny'],
        ];
    }
}
