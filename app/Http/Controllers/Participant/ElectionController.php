<?php

namespace App\Http\Controllers\Participant;

use App\Enums\ElectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CastElectionBallotRequest;
use App\Models\Election;
use App\Services\ElectionResultsService;
use App\Services\ElectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function index(): View
    {
        $elections = Election::query()
            ->with('musycab.period')
            ->where(function ($query) {
                $query->where('status', ElectionStatus::Open->value)
                    ->orWhereNotNull('results_published_at');
            })
            ->latest()
            ->paginate(15);

        $elections->getCollection()->each(function (Election $election): void {
            $election->setAttribute(
                'has_voted',
                $election->status === ElectionStatus::Open
                    ? $election->ballots()->where('participant_id', request()->user()->id)->exists()
                    : false,
            );
        });

        return view('participant.elections.index', compact('elections'));
    }

    public function show(Election $election): View|RedirectResponse
    {
        if ($election->status === ElectionStatus::Closed && $election->results_published_at !== null) {
            return redirect()->route('participant.elections.results', $election);
        }
        abort_unless($election->status === ElectionStatus::Open, 404);

        $election->load(['musycab.period', 'candidates']);
        $hasVoted = $election->ballots()->where('participant_id', request()->user()->id)->exists();

        return view('participant.elections.show', compact('election', 'hasVoted'));
    }

    public function vote(
        CastElectionBallotRequest $request,
        Election $election,
        ElectionService $elections,
    ): RedirectResponse {
        $elections->castBallot($request->user(), $election, $request->validated('candidate_ids'));

        return redirect()->route('participant.elections.show', $election)
            ->with('status', 'Suara berhasil dicatat dan tidak dapat diubah.');
    }

    public function results(Election $election, ElectionResultsService $results): View
    {
        abort_unless(
            $election->status === ElectionStatus::Closed
            && $election->results_published_at !== null,
            404,
        );

        return view('participant.elections.results', [
            'election' => $election->load('musycab.period'),
            'tally' => $results->calculate($election),
        ]);
    }
}
