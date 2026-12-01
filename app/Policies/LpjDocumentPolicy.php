<?php

namespace App\Policies;

use App\Enums\LpjDocumentStatus;
use App\Enums\PeriodStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\LpjDocument;
use App\Models\User;

class LpjDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('lpj.manage')
            || $user->hasPermission('lpj.review')
            || ($user->hasRole(UserRole::Participant)
                && $user->verification_status === VerificationStatus::Approved);
    }

    public function view(User $user, LpjDocument $document): bool
    {
        if ($user->hasRole(UserRole::Admin, UserRole::Superadmin)) {
            return $user->hasPermission('lpj.manage') || $user->hasPermission('lpj.review');
        }

        return $user->hasRole(UserRole::Participant)
            && $user->verification_status === VerificationStatus::Approved
            && $document->status === LpjDocumentStatus::Published;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('lpj.manage');
    }

    public function update(User $user, LpjDocument $document): bool
    {
        return $user->hasPermission('lpj.manage')
            && $document->period->status !== PeriodStatus::Archived;
    }

    public function delete(User $user, LpjDocument $document): bool
    {
        return $user->hasPermission('lpj.manage')
            && $document->period->status !== PeriodStatus::Archived;
    }

    public function review(User $user, LpjDocument $document): bool
    {
        return $user->hasPermission('lpj.review');
    }
}
