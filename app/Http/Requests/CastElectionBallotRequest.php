<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Election;
use Illuminate\Foundation\Http\FormRequest;

class CastElectionBallotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Participant)
            && $this->user()?->verification_status === VerificationStatus::Approved;
    }

    public function rules(): array
    {
        $election = $this->route('election');
        $maxSelections = $election instanceof Election ? $election->max_selections : 255;

        return [
            'candidate_ids' => ['required', 'array', 'min:1', 'max:'.$maxSelections],
            'candidate_ids.*' => ['required', 'integer', 'distinct', 'exists:candidates,id'],
        ];
    }
}
