<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionStatus;
use App\Enums\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateRequest;
use App\Models\ActivityLog;
use App\Models\Candidate;
use App\Models\Musycab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function index(): View
    {
        return view('admin.candidates.index', [
            'musycabs' => Musycab::query()
                ->with('period')
                ->withCount('candidates')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function forMusycab(Musycab $musycab): View
    {
        return view('admin.candidates.musycab', [
            'musycab' => $musycab->load('period'),
            'candidates' => $musycab->candidates()->orderBy('candidate_number')->orderBy('name')->get(),
            'editable' => $this->isEditable($musycab),
        ]);
    }

    public function create(Musycab $musycab): View
    {
        abort_unless($this->isEditable($musycab), 403);

        return view('admin.candidates.form', [
            'musycab' => $musycab,
            'candidate' => null,
        ]);
    }

    public function store(CandidateRequest $request, Musycab $musycab): RedirectResponse
    {
        abort_unless($this->isEditable($musycab), 403);
        $candidate = $musycab->candidates()->create($request->validated());
        $this->log($request, 'candidate.created', "Kandidat {$candidate->name} ditambahkan ke MUSYCAB {$musycab->name}.");

        return redirect()
            ->route('admin.musycabs.candidates.show', $musycab)
            ->with('status', 'Kandidat berhasil ditambahkan.');
    }

    public function edit(Musycab $musycab, Candidate $candidate): View
    {
        $this->ensureCandidateBelongsTo($musycab, $candidate);
        abort_unless($this->isEditable($musycab), 403);

        return view('admin.candidates.form', compact('musycab', 'candidate'));
    }

    public function update(
        CandidateRequest $request,
        Musycab $musycab,
        Candidate $candidate,
    ): RedirectResponse {
        $this->ensureCandidateBelongsTo($musycab, $candidate);
        abort_unless($this->isEditable($musycab), 403);
        $candidate->update($request->validated());
        $this->log($request, 'candidate.updated', "Data kandidat {$candidate->name} diperbarui.");

        return redirect()
            ->route('admin.musycabs.candidates.show', $musycab)
            ->with('status', 'Data kandidat berhasil diperbarui.');
    }

    public function destroy(
        Musycab $musycab,
        Candidate $candidate,
    ): RedirectResponse {
        $this->ensureCandidateBelongsTo($musycab, $candidate);
        abort_unless($this->isEditable($musycab), 403);
        $name = $candidate->name;
        $candidate->delete();
        $this->log(request(), 'candidate.deleted', "Kandidat {$name} dihapus.");

        return redirect()
            ->route('admin.musycabs.candidates.show', $musycab)
            ->with('status', 'Kandidat berhasil dihapus.');
    }

    private function isEditable(Musycab $musycab): bool
    {
        return $musycab->period->status !== PeriodStatus::Archived
            && ! $musycab->elections()->whereIn('status', [
                ElectionStatus::Open->value,
                ElectionStatus::Closed->value,
            ])->exists();
    }

    private function ensureCandidateBelongsTo(Musycab $musycab, Candidate $candidate): void
    {
        abort_unless($candidate->musycab_id === $musycab->id, 404);
    }

    private function log(CandidateRequest|Request $request, string $activity, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
