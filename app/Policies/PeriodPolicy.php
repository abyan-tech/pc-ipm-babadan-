<?php

namespace App\Policies;

use App\Models\Period;
use App\Models\User;

class PeriodPolicy
{
    public function manage(User $user): bool
    {
        return $user->hasPermission('periods.manage');
    }

    public function update(User $user, Period $period): bool
    {
        return $this->manage($user) && ! $period->isArchived();
    }

    public function delete(User $user, Period $period): bool
    {
        return $this->manage($user);
    }
}
