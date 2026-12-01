<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('participants.verify') ?? false;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }
}
