<?php

namespace App\Http\Controllers\Participant;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectedParticipantUpdateRequest;
use App\Services\ParticipantVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function status(Request $request): View|RedirectResponse
    {
        $participant = $request->user();

        if ($participant->verification_status === VerificationStatus::Approved) {
            return redirect()->route('participant.dashboard');
        }

        $participant->load('verificationHistories.changedBy:id,name');

        return view('participant.registration-status', [
            'participant' => $participant,
            'histories' => $participant->verificationHistories,
        ]);
    }

    public function edit(Request $request): View
    {
        abort_unless($request->user()->verification_status === VerificationStatus::Rejected, 403);

        return view('participant.registration-edit', ['participant' => $request->user()]);
    }

    public function update(
        RejectedParticipantUpdateRequest $request,
        ParticipantVerificationService $verification,
    ): RedirectResponse {
        $data = $request->validated();
        $photo = $request->file('profile_photo');
        unset($data['profile_photo']);

        $verification->resubmit($request->user(), $data, $photo);

        return redirect()
            ->route('participant.status')
            ->with('status', 'Data registrasi berhasil diperbarui dan dikirim ulang untuk verifikasi.');
    }
}
