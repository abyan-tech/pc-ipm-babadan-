<?php

namespace App\Services;

use App\Enums\ElectionStatus;
use App\Enums\MusycabStatus;
use App\Enums\PeriodStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\ActivityLog;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionBallot;
use App\Models\ElectionTieResolution;
use App\Models\Musycab;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ElectionService
{
    public function __construct(private readonly ElectionResultsService $results) {}

    public function create(User $actor, Musycab $musycab, array $attributes): Election
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $musycab, $attributes): Election {
            $musycab = Musycab::query()->lockForUpdate()->findOrFail($musycab->id);
            $this->ensurePeriodEditable($musycab);
            $candidateIds = $this->validatedCandidates($musycab, $attributes['candidate_ids']);
            $this->validateConfiguration(
                count($candidateIds),
                (int) $attributes['max_selections'],
                (int) $attributes['winner_count'],
            );

            $election = $musycab->elections()->create([
                'name' => $attributes['name'],
                'max_selections' => $attributes['max_selections'],
                'winner_count' => $attributes['winner_count'],
                'status' => ElectionStatus::Draft,
                'created_by' => $actor->id,
            ]);
            $election->candidates()->sync($candidateIds);
            $this->log($actor, 'election.created', "Pemilihan {$election->name} dibuat untuk MUSYCAB {$musycab->name}.");

            return $election;
        });
    }

    public function update(User $actor, Election $election, array $attributes): Election
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $election, $attributes): Election {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            $this->ensureDraft($election);
            $this->ensurePeriodEditable($election->musycab);
            $candidateIds = $this->validatedCandidates($election->musycab, $attributes['candidate_ids']);
            $this->validateConfiguration(
                count($candidateIds),
                (int) $attributes['max_selections'],
                (int) $attributes['winner_count'],
            );

            $election->update([
                'name' => $attributes['name'],
                'max_selections' => $attributes['max_selections'],
                'winner_count' => $attributes['winner_count'],
            ]);
            $election->candidates()->sync($candidateIds);
            $this->log($actor, 'election.updated', "Pemilihan {$election->name} diperbarui.");

            return $election;
        });
    }

    public function deleteDraft(User $actor, Election $election): void
    {
        $this->authorizeManagement($actor);

        DB::transaction(function () use ($actor, $election): void {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            $this->ensureDraft($election);
            $this->ensurePeriodEditable($election->musycab);
            $name = $election->name;
            $election->delete();
            $this->log($actor, 'election.deleted', "Pemilihan draft {$name} dihapus.");
        });
    }

    public function open(User $actor, Election $election): Election
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $election): Election {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            $this->ensureDraft($election);
            $this->ensurePeriodActive($election->musycab);
            if ($election->musycab->status === MusycabStatus::Completed) {
                throw ValidationException::withMessages([
                    'musycab' => 'Pemilihan tidak dapat dibuka pada MUSYCAB yang sudah selesai.',
                ]);
            }
            $this->validateConfiguration(
                $election->candidates()->count(),
                $election->max_selections,
                $election->winner_count,
            );

            $election->forceFill([
                'status' => ElectionStatus::Open,
                'opened_at' => now(),
            ])->save();
            $this->log($actor, 'election.opened', "Pemilihan {$election->name} dibuka untuk peserta.");

            return $election;
        });
    }

    public function close(User $actor, Election $election): Election
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $election): Election {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            if ($election->status !== ElectionStatus::Open) {
                throw ValidationException::withMessages([
                    'election' => 'Hanya pemilihan yang sedang berlangsung dapat ditutup.',
                ]);
            }

            $election->forceFill([
                'status' => ElectionStatus::Closed,
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ])->save();
            $this->log($actor, 'election.closed', "Pemilihan {$election->name} ditutup.");

            return $election;
        });
    }

    public function publishResults(User $actor, Election $election): Election
    {
        $this->authorizeManagement($actor);

        return DB::transaction(function () use ($actor, $election): Election {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            if ($election->status !== ElectionStatus::Closed) {
                throw ValidationException::withMessages([
                    'election' => 'Hasil hanya dapat dipublikasikan setelah pemilihan ditutup.',
                ]);
            }
            if ($election->results_published_at !== null) {
                throw ValidationException::withMessages([
                    'election' => 'Hasil pemilihan ini sudah dipublikasikan.',
                ]);
            }

            $tally = $this->results->calculate($election);
            if ($tally['tie_requires_resolution']) {
                throw ValidationException::withMessages([
                    'election' => 'Seri pada batas kursi harus diselesaikan superadmin sebelum hasil diterbitkan.',
                ]);
            }

            $election->forceFill([
                'results_published_at' => now(),
                'published_by' => $actor->id,
            ])->save();
            $this->log($actor, 'election.results_published', "Hasil agregat pemilihan {$election->name} dipublikasikan.");

            return $election;
        });
    }

    public function resolveTie(
        User $actor,
        Election $election,
        array $candidateIds,
        string $reason,
    ): ElectionTieResolution {
        if (! $actor->hasRole(UserRole::Superadmin)) {
            throw new AuthorizationException('Hanya superadmin yang dapat menyelesaikan hasil seri.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan keputusan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($actor, $election, $candidateIds, $reason): ElectionTieResolution {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            if ($election->status !== ElectionStatus::Closed || $election->results_published_at !== null) {
                throw ValidationException::withMessages([
                    'election' => 'Seri hanya dapat diselesaikan sebelum hasil pemilihan dipublikasikan.',
                ]);
            }
            if ($election->tieResolution()->exists()) {
                throw ValidationException::withMessages([
                    'election' => 'Keputusan seri untuk pemilihan ini sudah tercatat.',
                ]);
            }

            $tally = $this->results->calculate($election);
            if (! $tally['tie_requires_resolution']) {
                throw ValidationException::withMessages([
                    'election' => 'Pemilihan ini tidak memiliki seri yang memengaruhi jumlah kursi.',
                ]);
            }

            $candidateIds = array_map('intval', $candidateIds);
            if (count(array_unique($candidateIds)) !== count($candidateIds)) {
                throw ValidationException::withMessages([
                    'candidate_ids' => 'Setiap kandidat hanya boleh dipilih satu kali.',
                ]);
            }
            $tiedIds = $tally['tie_candidates']->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (
                count($candidateIds) !== $tally['seats_to_resolve']
                || array_diff($candidateIds, $tiedIds) !== []
            ) {
                throw ValidationException::withMessages([
                    'candidate_ids' => 'Pilih tepat sejumlah kursi yang tersedia dari kandidat yang seri.',
                ]);
            }

            $resolution = $election->tieResolution()->create([
                'resolved_by' => $actor->id,
                'reason' => $reason,
            ]);
            $resolution->selectedCandidates()->sync($candidateIds);
            $this->log($actor, 'election.tie_resolved', "Superadmin menyelesaikan seri pada pemilihan {$election->name}.");

            return $resolution;
        });
    }

    public function castBallot(User $participant, Election $election, array $candidateIds): ElectionBallot
    {
        if (! $participant->hasRole(UserRole::Participant)) {
            throw new AuthorizationException('Hanya peserta yang dapat memberikan suara.');
        }

        return DB::transaction(function () use ($participant, $election, $candidateIds): ElectionBallot {
            $election = Election::query()->lockForUpdate()->findOrFail($election->id);
            $participant = User::query()->lockForUpdate()->findOrFail($participant->id);
            if (
                ! $participant->hasRole(UserRole::Participant)
                || $participant->verification_status !== VerificationStatus::Approved
            ) {
                throw new AuthorizationException('Hanya peserta terverifikasi yang dapat memilih.');
            }
            if ($election->status !== ElectionStatus::Open) {
                throw ValidationException::withMessages([
                    'election' => 'Pemilihan ini tidak sedang dibuka.',
                ]);
            }
            if ($election->musycab->period->status !== PeriodStatus::Active) {
                throw ValidationException::withMessages([
                    'election' => 'Pemilihan tidak aktif karena periodenya bukan periode kepengurusan aktif.',
                ]);
            }
            if ($election->ballots()->where('participant_id', $participant->id)->exists()) {
                throw ValidationException::withMessages([
                    'ballot' => 'Suara Anda sudah tercatat dan tidak dapat diubah.',
                ]);
            }

            $candidateIds = array_map('intval', $candidateIds);
            if (count(array_unique($candidateIds)) !== count($candidateIds)) {
                throw ValidationException::withMessages([
                    'candidate_ids' => 'Setiap kandidat hanya boleh dipilih satu kali.',
                ]);
            }
            if (
                $candidateIds === []
                || count($candidateIds) > $election->max_selections
            ) {
                throw ValidationException::withMessages([
                    'candidate_ids' => "Pilih antara 1 dan {$election->max_selections} kandidat.",
                ]);
            }

            $electionCandidates = $election->candidates()
                ->whereIn('candidates.id', $candidateIds)
                ->get();
            if ($electionCandidates->count() !== count($candidateIds)) {
                throw ValidationException::withMessages([
                    'candidate_ids' => 'Pilihan memuat kandidat yang tidak terdaftar pada pemilihan ini.',
                ]);
            }

            $ballot = $election->ballots()->create([
                'participant_id' => $participant->id,
                'cast_at' => now(),
            ]);
            $ballot->choices()->createMany(
                $electionCandidates->map(fn (Candidate $candidate) => [
                    'election_candidate_id' => $candidate->pivot->id,
                ])->all(),
            );

            return $ballot;
        });
    }

    private function validatedCandidates(Musycab $musycab, array $candidateIds): array
    {
        $candidateIds = array_map('intval', $candidateIds);
        if (count(array_unique($candidateIds)) !== count($candidateIds)) {
            throw ValidationException::withMessages([
                'candidate_ids' => 'Kandidat tidak boleh didaftarkan lebih dari satu kali.',
            ]);
        }
        $count = Candidate::query()
            ->where('musycab_id', $musycab->id)
            ->whereIn('id', $candidateIds)
            ->count();

        if ($candidateIds === [] || $count !== count($candidateIds)) {
            throw ValidationException::withMessages([
                'candidate_ids' => 'Pilih kandidat dari MUSYCAB yang dipilih.',
            ]);
        }

        return $candidateIds;
    }

    private function validateConfiguration(int $candidateCount, int $maxSelections, int $winnerCount): void
    {
        if ($candidateCount < 1) {
            throw ValidationException::withMessages([
                'candidate_ids' => 'Tambahkan minimal satu kandidat sebelum membuat atau membuka pemilihan.',
            ]);
        }
        if ($maxSelections > $candidateCount) {
            throw ValidationException::withMessages([
                'max_selections' => 'Batas pilihan tidak boleh melebihi jumlah kandidat pada pemilihan.',
            ]);
        }
        if ($winnerCount > $candidateCount) {
            throw ValidationException::withMessages([
                'winner_count' => 'Jumlah formatur tidak boleh melebihi jumlah kandidat.',
            ]);
        }
    }

    private function ensureDraft(Election $election): void
    {
        if ($election->status !== ElectionStatus::Draft) {
            throw ValidationException::withMessages([
                'election' => 'Pemilihan hanya dapat diubah saat masih berstatus draft.',
            ]);
        }
    }

    private function ensurePeriodEditable(Musycab $musycab): void
    {
        if ($musycab->period->status === PeriodStatus::Archived) {
            throw ValidationException::withMessages([
                'musycab' => 'Pemilihan pada periode arsip tidak dapat diubah.',
            ]);
        }
    }

    private function ensurePeriodActive(Musycab $musycab): void
    {
        if ($musycab->period->status !== PeriodStatus::Active) {
            throw ValidationException::withMessages([
                'musycab' => 'Pemilihan hanya dapat dibuka pada periode kepengurusan yang aktif.',
            ]);
        }
    }

    private function authorizeManagement(User $actor): void
    {
        if (! $actor->hasPermission('elections.manage')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengelola pemilihan.');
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
