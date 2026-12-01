<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodRequest;
use App\Models\Period;
use App\Services\MediaUploadService;
use App\Services\PeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        return view('admin.periods.index', [
            'periods' => Period::query()
                ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")
                ->orderByDesc('start_year')
                ->paginate(12),
            'totalCount' => Period::query()->count(),
            'draftCount' => Period::query()->where('status', 'draft')->count(),
            'activeCount' => Period::query()->where('status', 'active')->count(),
            'archivedCount' => Period::query()->where('status', 'archived')->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.periods.form', ['period' => null]);
    }

    public function store(PeriodRequest $request, PeriodService $periods): RedirectResponse
    {
        $periods->createDraft($request->user(), $request->validated());

        return redirect()
            ->route('admin.periods.index')
            ->with('status', 'Draft periode berhasil dibuat.');
    }

    public function edit(Period $period): View
    {
        Gate::authorize('update', $period);

        return view('admin.periods.form', compact('period'));
    }

    public function update(
        PeriodRequest $request,
        Period $period,
        PeriodService $periods,
    ): RedirectResponse {
        Gate::authorize('update', $period);
        $periods->update($request->user(), $period, $request->validated());

        return redirect()
            ->route('admin.periods.index')
            ->with('status', 'Data periode berhasil diperbarui.');
    }

    public function activate(Period $period, PeriodService $periods): RedirectResponse
    {
        $wasArchived = $period->isArchived();
        $periods->activate(request()->user(), $period);

        return redirect()
            ->route('admin.periods.index')
            ->with(
                'status',
                $wasArchived
                    ? 'Periode arsip dibuka kembali. Periode aktif sebelumnya otomatis diarsipkan.'
                    : 'Periode berhasil diaktifkan. Periode aktif sebelumnya otomatis diarsipkan.',
            );
    }

    public function archive(Period $period, PeriodService $periods): RedirectResponse
    {
        $periods->archive(request()->user(), $period);

        return redirect()
            ->route('admin.periods.index')
            ->with('status', 'Periode berhasil diarsipkan.');
    }

    public function destroy(
        Period $period,
        PeriodService $periods,
        MediaUploadService $uploads,
    ): RedirectResponse {
        Gate::authorize('delete', $period);
        $periods->delete(request()->user(), $period, $uploads);

        return redirect()
            ->route('admin.periods.index')
            ->with('status', 'Periode beserta data organisasi dan media terkait berhasil dihapus.');
    }
}
