<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionStatus;
use App\Enums\PeriodStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ElectionRequest;
use App\Http\Requests\ResolveElectionTieRequest;
use App\Models\Election;
use App\Models\Musycab;
use App\Services\ElectionResultsService;
use App\Services\ElectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ElectionController extends Controller
{
    public function index(): View
    {
        abort_unless(
            request()->user()->hasPermission('elections.manage')
            || request()->user()->hasPermission('elections.results.view_aggregate'),
            403,
        );

        return view('admin.elections.index', [
            'elections' => Election::query()
                ->with(['musycab.period'])
                ->withCount(['ballots', 'candidates'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.elections.form', [
            'election' => null,
            'musycabs' => Musycab::query()
                ->with(['period', 'candidates'])
                ->whereHas('period', fn ($query) => $query->where('status', '!=', PeriodStatus::Archived->value))
                ->latest()
                ->get(),
        ]);
    }

    public function store(ElectionRequest $request, ElectionService $elections): RedirectResponse
    {
        $attributes = $request->validated();
        $musycab = Musycab::query()->findOrFail($attributes['musycab_id']);

        $elections->create($request->user(), $musycab, $attributes);

        return redirect()->route('admin.elections.index')->with('status', 'Pemilihan berhasil dibuat sebagai draft.');
    }

    public function edit(Election $election): View
    {
        abort_unless($election->status === ElectionStatus::Draft, 403);
        abort_if($election->musycab->period->status === PeriodStatus::Archived, 403);

        return view('admin.elections.form', [
            'election' => $election->load(['musycab.candidates', 'candidates']),
            'musycabs' => collect([$election->musycab]),
        ]);
    }

    public function update(
        ElectionRequest $request,
        Election $election,
        ElectionService $elections,
    ): RedirectResponse {
        $elections->update($request->user(), $election, $request->validated());

        return redirect()->route('admin.elections.index')->with('status', 'Konfigurasi pemilihan berhasil diperbarui.');
    }

    public function destroy(Election $election, ElectionService $elections): RedirectResponse
    {
        $elections->deleteDraft(request()->user(), $election);

        return redirect()->route('admin.elections.index')->with('status', 'Pemilihan draft berhasil dihapus.');
    }

    public function open(Election $election, ElectionService $elections): RedirectResponse
    {
        $elections->open(request()->user(), $election);

        return redirect()->route('admin.elections.index')->with('status', 'Pemilihan dibuka untuk peserta.');
    }

    public function close(Election $election, ElectionService $elections): RedirectResponse
    {
        $elections->close(request()->user(), $election);

        return redirect()->route('admin.elections.index')->with('status', 'Pemilihan ditutup.');
    }

    public function publish(Election $election, ElectionService $elections): RedirectResponse
    {
        $elections->publishResults(request()->user(), $election);

        return redirect()->route('admin.elections.index')->with('status', 'Hasil agregat berhasil dipublikasikan.');
    }

    public function results(Election $election, ElectionResultsService $results): View
    {
        abort_unless($election->status === ElectionStatus::Closed, 404);

        return view('admin.elections.results', [
            'election' => $election->load(['musycab.period', 'tieResolution.resolvedBy', 'tieResolution.selectedCandidates']),
            'tally' => $results->calculate($election),
            'published' => $election->results_published_at !== null,
        ]);
    }

    public function resolveTie(
        ResolveElectionTieRequest $request,
        Election $election,
        ElectionService $elections,
    ): RedirectResponse {
        $elections->resolveTie(
            $request->user(),
            $election,
            $request->validated('candidate_ids'),
            $request->validated('reason'),
        );

        return redirect()->route('admin.elections.results', $election)
            ->with('status', 'Keputusan seri berhasil dicatat.');
    }

    public function votes(Election $election): View
    {
        abort_unless(request()->user()->hasRole(UserRole::Superadmin), 403);
        abort_unless($election->status === ElectionStatus::Closed, 404);

        return view('admin.elections.votes', [
            'election' => $election,
            'ballots' => $election->ballots()
                ->with(['participant:id,name,email', 'choices.electionCandidate.candidate'])
                ->latest('cast_at')
                ->paginate(30),
        ]);
    }
}
