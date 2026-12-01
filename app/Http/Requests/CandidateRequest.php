<?php

namespace App\Http\Requests;

use App\Models\Candidate;
use App\Models\Musycab;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('candidates.manage') ?? false;
    }

    public function rules(): array
    {
        $musycab = $this->route('musycab');
        $candidate = $this->route('candidate');
        $musycabId = $musycab instanceof Musycab ? $musycab->id : 0;
        $candidateId = $candidate instanceof Candidate ? $candidate->id : null;
        $candidateNumberRule = Rule::unique('candidates', 'candidate_number')
            ->where('musycab_id', $musycabId);
        if ($candidateId !== null) {
            $candidateNumberRule->ignore($candidateId);
        }

        return [
            'name' => ['required', 'string', 'max:180'],
            'origin_name' => ['required', 'string', 'max:180'],
            'biography' => ['nullable', 'string', 'max:5000'],
            'candidate_number' => [
                'nullable',
                'integer',
                'min:1',
                'max:65535',
                $candidateNumberRule,
            ],
        ];
    }
}
