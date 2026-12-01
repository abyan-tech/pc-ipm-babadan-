<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMusycabRequest;
use App\Http\Requests\UpdateMusycabRequest;
use App\Models\Musycab;
use App\Models\Period;
use App\Services\MusycabService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MusycabController extends Controller
{
    public function index(): View
    {
        return view('admin.musycabs.index', [
            'musycabs' => Musycab::query()
                ->with('period')
                ->withCount(['candidates', 'elections'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.musycabs.form', [
            'musycab' => null,
            'periods' => Period::query()
                ->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value])
                ->orderByDesc('start_year')
                ->get(),
        ]);
    }

    public function store(StoreMusycabRequest $request, MusycabService $musycabs): RedirectResponse
    {
        $musycabs->create($request->user(), $request->validated());

        return redirect()->route('admin.musycabs.index')->with('status', 'Data MUSYCAB berhasil ditambahkan.');
    }

    public function edit(Musycab $musycab): View
    {
        abort_if($musycab->period->status === PeriodStatus::Archived, 403);
        abort_if($musycab->elections()->whereIn('status', ['open', 'closed'])->exists(), 403);

        return view('admin.musycabs.form', [
            'musycab' => $musycab,
            'periods' => collect(),
        ]);
    }

    public function update(
        UpdateMusycabRequest $request,
        Musycab $musycab,
        MusycabService $musycabs,
    ): RedirectResponse {
        $musycabs->update($request->user(), $musycab, $request->validated());

        return redirect()->route('admin.musycabs.index')->with('status', 'Data MUSYCAB berhasil diperbarui.');
    }

    public function destroy(Musycab $musycab, MusycabService $musycabs): RedirectResponse
    {
        $musycabs->delete(request()->user(), $musycab);

        return redirect()->route('admin.musycabs.index')->with('status', 'Data MUSYCAB berhasil dihapus.');
    }
}
