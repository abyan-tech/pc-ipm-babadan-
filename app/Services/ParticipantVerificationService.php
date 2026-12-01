<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\ActivityLog;
use App\Models\ParticipantVerificationHistory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParticipantVerificationService
{
    public function __construct(private readonly MediaUploadService $uploads) {}

    public function register(array $attributes, ?UploadedFile $photo): User
    {
        return DB::transaction(function () use ($attributes, $photo): User {
            $user = new User;
            $user->forceFill([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'username' => 'peserta-'.Str::lower(Str::random(20)),
                'password' => $attributes['password'],
                'whatsapp' => $attributes['whatsapp'],
                'identity_number' => $attributes['identity_number'] ?? null,
                'origin_name' => $attributes['origin_name'],
                'profile_photo_path' => $photo
                    ? $this->uploads->storePrivate($photo, 'participant-photos')
                    : null,
                'role' => UserRole::Participant,
                'verification_status' => VerificationStatus::Pending,
            ]);
            $user->save();

            $this->recordStatusChange($user, null, VerificationStatus::Pending, null, $user);
            $this->log($user, 'participant.registered', "Registrasi peserta baru dibuat (ID {$user->id}).");

            return $user;
        });
    }

    public function resubmit(
        User $participant,
        array $attributes,
        ?UploadedFile $photo,
    ): User {
        [$participant, $oldPhoto] = DB::transaction(function () use ($participant, $attributes, $photo): array {
            $participant = User::query()->lockForUpdate()->findOrFail($participant->id);
            $this->ensureRejectedParticipant($participant);
            $oldStatus = $participant->verification_status;
            $oldPhoto = $participant->profile_photo_path;

            $participant->fill([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'whatsapp' => $attributes['whatsapp'],
                'identity_number' => $attributes['identity_number'] ?? null,
                'origin_name' => $attributes['origin_name'],
            ]);

            if ($participant->isDirty('email')) {
                $participant->email_verified_at = null;
            }

            if ($photo !== null) {
                $participant->profile_photo_path = $this->uploads->storePrivate($photo, 'participant-photos');
            }

            $participant->forceFill([
                'verification_status' => VerificationStatus::Pending,
                'verified_at' => null,
                'verified_by' => null,
                'rejection_reason' => null,
            ]);
            $participant->save();

            $this->recordStatusChange(
                $participant,
                $oldStatus,
                VerificationStatus::Pending,
                'Peserta memperbarui data dan mengirim ulang registrasi.',
                $participant,
            );
            $this->log(
                $participant,
                'participant.registration_resubmitted',
                "Peserta mengirim ulang registrasi (ID {$participant->id}).",
            );

            return [$participant, $photo !== null ? $oldPhoto : null];
        });

        if ($oldPhoto !== null) {
            $this->uploads->deletePrivate($oldPhoto);
        }

        return $participant;
    }

    public function approve(User $reviewer, User $participant): User
    {
        $this->authorizeReview($reviewer);

        return DB::transaction(function () use ($reviewer, $participant): User {
            $participant = User::query()->lockForUpdate()->findOrFail($participant->id);
            $this->ensurePendingParticipant($participant);
            $fromStatus = $participant->verification_status;
            $participant->forceFill([
                'verification_status' => VerificationStatus::Approved,
                'verified_at' => now(),
                'verified_by' => $reviewer->id,
                'rejection_reason' => null,
            ])->save();

            $this->recordStatusChange(
                $participant,
                $fromStatus,
                VerificationStatus::Approved,
                null,
                $reviewer,
            );
            $this->log(
                $reviewer,
                'participant.approved',
                "Registrasi peserta ID {$participant->id} disetujui.",
            );

            return $participant;
        });
    }

    public function reject(User $reviewer, User $participant, string $reason): User
    {
        $this->authorizeReview($reviewer);

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($reviewer, $participant, $reason): User {
            $participant = User::query()->lockForUpdate()->findOrFail($participant->id);
            $this->ensurePendingParticipant($participant);
            $fromStatus = $participant->verification_status;
            $participant->forceFill([
                'verification_status' => VerificationStatus::Rejected,
                'verified_at' => null,
                'verified_by' => null,
                'rejection_reason' => $reason,
            ])->save();

            $this->recordStatusChange(
                $participant,
                $fromStatus,
                VerificationStatus::Rejected,
                $reason,
                $reviewer,
            );
            $this->log(
                $reviewer,
                'participant.rejected',
                "Registrasi peserta ID {$participant->id} ditolak.",
            );

            return $participant;
        });
    }

    private function ensurePendingParticipant(User $participant): void
    {
        if (
            ! $participant->hasRole(UserRole::Participant)
            || $participant->verification_status !== VerificationStatus::Pending
        ) {
            throw ValidationException::withMessages([
                'participant' => 'Hanya registrasi peserta yang sedang menunggu verifikasi dapat diproses.',
            ]);
        }
    }

    private function ensureRejectedParticipant(User $participant): void
    {
        if (
            ! $participant->hasRole(UserRole::Participant)
            || $participant->verification_status !== VerificationStatus::Rejected
        ) {
            throw ValidationException::withMessages([
                'registration' => 'Hanya peserta dengan registrasi ditolak yang dapat memperbarui dan mengirim ulang data.',
            ]);
        }
    }

    private function authorizeReview(User $reviewer): void
    {
        if (! $reviewer->hasPermission('participants.verify')) {
            throw new AuthorizationException('Anda tidak memiliki izin memverifikasi peserta.');
        }
    }

    private function recordStatusChange(
        User $participant,
        ?VerificationStatus $fromStatus,
        VerificationStatus $toStatus,
        ?string $reason,
        User $actor,
    ): void {
        ParticipantVerificationHistory::query()->create([
            'user_id' => $participant->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'changed_by' => $actor->id,
        ]);
    }

    private function log(User $actor, string $activity, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => request()->ip(),
        ]);
    }
}
