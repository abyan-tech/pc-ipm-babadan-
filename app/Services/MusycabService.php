<?php

namespace App\Services;

use App\Enums\ElectionStatus;
use App\Enums\PeriodStatus;
use App\Models\ActivityLog;
use App\Models\Musycab;
use App\Models\Period;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MusycabService
{
    public function create(User $actor, array $attributes): Musycab
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $attributes): Musycab {
            $period = Period::query()->lockForUpdate()->findOrFail($attributes['period_id']);
            $this->ensurePeriodEditable($period);
            $musycab = $period->musycabs()->create($attributes);
            $this->log($actor, 'musycab.created', "MUSYCAB {$musycab->name} dibuat.");

            return $musycab;
        });
    }

    public function update(User $actor, Musycab $musycab, array $attributes): Musycab
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $musycab, $attributes): Musycab {
            $musycab = Musycab::query()->lockForUpdate()->findOrFail($musycab->id);
            $this->ensurePeriodEditable($musycab->period);
            $this->ensureNoStartedElections($musycab);
            $musycab->update($attributes);
            $this->log($actor, 'musycab.updated', "MUSYCAB {$musycab->name} diperbarui.");

            return $musycab;
        });
    }

    public function delete(User $actor, Musycab $musycab): void
    {
        $this->authorizeManagement($actor);

        DB::transaction(function () use ($actor, $musycab): void {
            $musycab = Musycab::query()->lockForUpdate()->findOrFail($musycab->id);
            $this->ensurePeriodEditable($musycab->period);
            $this->ensureNoStartedElections($musycab);
            $name = $musycab->name;
            $musycab->delete();
            $this->log($actor, 'musycab.deleted', "MUSYCAB {$name} beserta data draft terkait dihapus.");
        });
    }

    private function ensurePeriodEditable(Period $period): void
    {
        if ($period->status === PeriodStatus::Archived) {
            throw ValidationException::withMessages([
                'period' => 'Data MUSYCAB pada periode arsip tidak dapat diubah.',
            ]);
        }
    }

    private function ensureNoStartedElections(Musycab $musycab): void
    {
        if ($musycab->elections()->whereIn('status', [
            ElectionStatus::Open->value,
            ElectionStatus::Closed->value,
        ])->exists()) {
            throw ValidationException::withMessages([
                'musycab' => 'Data MUSYCAB tidak dapat diubah setelah pemilihan dimulai.',
            ]);
        }
    }

    private function authorizeManagement(User $actor): void
    {
        if (! $actor->hasPermission('musycab.manage')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengelola MUSYCAB.');
        }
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
