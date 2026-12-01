<?php

namespace App\Services;

use App\Models\Election;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ElectionResultsService
{
    public function calculate(Election $election): array
    {
        $voteCounts = DB::table('election_ballot_choices')
            ->join('election_candidates', 'election_candidates.id', '=', 'election_ballot_choices.election_candidate_id')
            ->where('election_candidates.election_id', $election->id)
            ->select('election_candidates.candidate_id')
            ->selectRaw('COUNT(*) as vote_count')
            ->groupBy('election_candidates.candidate_id')
            ->pluck('vote_count', 'candidate_id');

        $candidates = $election->candidates()
            ->orderBy('candidates.candidate_number')
            ->orderBy('candidates.id')
            ->get()
            ->each(fn ($candidate) => $candidate->setAttribute(
                'vote_count',
                (int) ($voteCounts[$candidate->id] ?? 0),
            ));

        $ordered = $candidates->sort(function ($first, $second): int {
            return ($second->vote_count <=> $first->vote_count)
                ?: (($first->candidate_number ?? PHP_INT_MAX) <=> ($second->candidate_number ?? PHP_INT_MAX))
                ?: ($first->id <=> $second->id);
        })->values();

        $seatCount = min($election->winner_count, $ordered->count());
        if ($seatCount === 0) {
            return [
                'candidates' => $ordered,
                'winners' => new Collection,
                'tie_candidates' => new Collection,
                'seats_to_resolve' => 0,
                'tie_requires_resolution' => false,
                'resolution' => null,
            ];
        }

        $cutoffVotes = $ordered->get($seatCount - 1)->vote_count;
        $aboveCutoff = $ordered->filter(fn ($candidate) => $candidate->vote_count > $cutoffVotes)->values();
        $tieCandidates = $ordered->filter(fn ($candidate) => $candidate->vote_count === $cutoffVotes)->values();
        $seatsToResolve = $seatCount - $aboveCutoff->count();
        $needsResolution = $tieCandidates->count() > $seatsToResolve;
        $resolution = $election->tieResolution()->with('selectedCandidates')->first();

        if ($needsResolution && $resolution === null) {
            $winners = $aboveCutoff;
        } elseif ($resolution !== null) {
            $winners = $aboveCutoff
                ->concat($resolution->selectedCandidates)
                ->unique('id')
                ->values();
        } else {
            $winners = $ordered->take($seatCount)->values();
        }

        return [
            'candidates' => $ordered,
            'winners' => $winners,
            'tie_candidates' => $needsResolution ? $tieCandidates : new Collection,
            'seats_to_resolve' => $needsResolution ? $seatsToResolve : 0,
            'tie_requires_resolution' => $needsResolution && $resolution === null,
            'resolution' => $resolution,
        ];
    }
}
