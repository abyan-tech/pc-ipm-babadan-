<?php

namespace App\Services;

use App\Enums\ElectionStatus;
use App\Enums\PeriodStatus;
use App\Models\ActivityLog;
use App\Models\LpjDocument;
use App\Models\Member;
use App\Models\Period;
use App\Models\ProgramKerja;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodService
{
    public function createDraft(User $actor, array $attributes): Period
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $attributes): Period {
            $period = new Period;
            $period->fill($attributes);
            $period->status = PeriodStatus::Draft;
            $period->save();

            $this->log($actor, 'period.created', "Periode {$period->name} dibuat sebagai draft.");

            return $period;
        });
    }

    public function update(User $actor, Period $period, array $attributes): Period
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $period, $attributes): Period {
            $period = Period::query()->lockForUpdate()->findOrFail($period->id);

            if ($period->status === PeriodStatus::Archived) {
                throw ValidationException::withMessages([
                    'period' => 'Periode arsip tidak dapat diubah.',
                ]);
            }

            $period->fill($attributes);
            $period->save();

            $this->log($actor, 'period.updated', "Data periode {$period->name} diperbarui.");

            return $period;
        });
    }

    public function activate(User $actor, Period $period): Period
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $period): Period {
            Period::query()->orderBy('id')->lockForUpdate()->get(['id']);
            $period = Period::query()->lockForUpdate()->findOrFail($period->id);

            if ($period->status === PeriodStatus::Active) {
                return $period;
            }
            if (
                Period::query()
                    ->where('status', PeriodStatus::Active->value)
                    ->whereHas('musycabs.elections', fn ($query) => $query->where('status', ElectionStatus::Open->value))
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'period' => 'Periode aktif tidak dapat diganti selama pemilihan masih berlangsung.',
                ]);
            }

            $wasArchived = $period->status === PeriodStatus::Archived;

            Period::query()
                ->where('status', PeriodStatus::Active->value)
                ->where('id', '!=', $period->id)
                ->update([
                    'status' => PeriodStatus::Archived->value,
                    'updated_at' => now(),
                ]);

            $period->status = PeriodStatus::Active;
            $period->save();

            $this->log(
                $actor,
                $wasArchived ? 'period.reactivated' : 'period.activated',
                $wasArchived
                    ? "Periode arsip {$period->name} dibuka kembali dan diaktifkan."
                    : "Periode {$period->name} diaktifkan.",
            );

            return $period;
        });
    }

    public function archive(User $actor, Period $period): Period
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $period): Period {
            $period = Period::query()->lockForUpdate()->findOrFail($period->id);

            if ($period->status === PeriodStatus::Archived) {
                return $period;
            }
            $this->ensureNoOpenElection($period);

            $period->status = PeriodStatus::Archived;
            $period->save();

            $this->log($actor, 'period.archived', "Periode {$period->name} diarsipkan.");

            return $period;
        });
    }

    public function delete(User $actor, Period $period, MediaUploadService $uploads): void
    {
        $this->authorizeManagement($actor);

        [$photoPaths, $documentationPaths, $lpjPaths] = DB::transaction(function () use ($actor, $period): array {
            $period = Period::query()->lockForUpdate()->findOrFail($period->id);
            $this->ensureNoOpenElection($period);
            $photoPaths = Member::query()
                ->where('period_id', $period->id)
                ->whereNotNull('photo_path')
                ->pluck('photo_path')
                ->all();
            $documentationPaths = ProgramKerja::query()
                ->where('period_id', $period->id)
                ->whereNotNull('documentation_path')
                ->pluck('documentation_path')
                ->all();
            $lpjPaths = LpjDocument::query()
                ->where('period_id', $period->id)
                ->pluck('file_path')
                ->all();

            $this->log(
                $actor,
                'period.deleted',
                "Periode {$period->name} beserta data organisasi, LPJ, MUSYCAB, hasil pemilihan, dan media terkait dihapus.",
            );

            ProgramKerja::query()->where('period_id', $period->id)->delete();
            LpjDocument::query()->where('period_id', $period->id)->delete();
            Member::query()->where('period_id', $period->id)->delete();
            $period->bidangs()->delete();
            $period->delete();

            return [$photoPaths, $documentationPaths, $lpjPaths];
        });

        $uploads->deletePublicMany($photoPaths);
        $uploads->deletePrivateMany(array_merge($documentationPaths, $lpjPaths));
    }

    private function authorizeManagement(User $actor): void
    {
        if (! $actor->hasPermission('periods.manage')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengelola periode.');
        }
    }

    private function ensureNoOpenElection(Period $period): void
    {
        if (
            $period->musycabs()
                ->whereHas('elections', fn ($query) => $query->where('status', ElectionStatus::Open->value))
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'period' => 'Periode tidak dapat diarsipkan atau dihapus selama pemilihan masih berlangsung.',
            ]);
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
