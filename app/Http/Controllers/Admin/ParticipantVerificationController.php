<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectParticipantRequest;
use App\Models\User;
use App\Services\ParticipantVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $participants = User::query()
            ->select([
                'id',
                'name',
                'email',
                'whatsapp',
                'identity_number',
                'origin_name',
                'verification_status',
                'created_at',
            ])
            ->where('role', UserRole::Participant->value)
            ->when(
                $filters['status'] ?? null,
                fn ($query, string $status) => $query->where('verification_status', $status),
            )
            ->when(
                $filters['q'] ?? null,
                fn ($query, string $search) => $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                }),
            )
            ->orderByRaw("CASE verification_status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.participants.index', [
            'participants' => $participants,
            'selectedStatus' => $filters['status'] ?? '',
            'search' => $filters['q'] ?? '',
            'statuses' => VerificationStatus::cases(),
        ]);
    }

    public function show(User $participant): View
    {
        abort_unless($participant->hasRole(UserRole::Participant), 404);
        $participant->load('verificationHistories.changedBy:id,name');

        return view('admin.participants.show', [
            'participant' => $participant,
            'histories' => $participant->verificationHistories,
        ]);
    }

    public function photo(User $participant): StreamedResponse
    {
        abort_unless($participant->hasRole(UserRole::Participant) && $participant->profile_photo_path, 404);
        abort_unless(Storage::disk('local')->exists($participant->profile_photo_path), 404);

        return Storage::disk('local')->response(
            $participant->profile_photo_path,
            null,
            ['Cache-Control' => 'private, no-store'],
        );
    }

    public function approve(
        User $participant,
        ParticipantVerificationService $verification,
    ): RedirectResponse {
        $verification->approve(request()->user(), $participant);

        return redirect()
            ->route('admin.participants.show', $participant)
            ->with('status', 'Peserta berhasil diverifikasi.');
    }

    public function reject(
        RejectParticipantRequest $request,
        User $participant,
        ParticipantVerificationService $verification,
    ): RedirectResponse {
        abort_unless($participant->hasRole(UserRole::Participant), 404);
        $verification->reject($request->user(), $participant, $request->validated('reason'));

        return redirect()
            ->route('admin.participants.show', $participant)
            ->with('status', 'Registrasi peserta ditolak. Alasan penolakan disimpan.');
    }
}
