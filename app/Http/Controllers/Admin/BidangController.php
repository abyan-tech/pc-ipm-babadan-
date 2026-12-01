<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BidangRequest;
use App\Models\ActivityLog;
use App\Models\Bidang;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BidangController extends Controller
{
    public function index(): View
    {
        $periodId = request()->query('period_id');

        return view('admin.organization.bidangs.index', [
            'bidangs' => Bidang::query()
                ->with('period')
                ->when(is_numeric($periodId), fn ($query) => $query->where('period_id', $periodId))
                ->orderBy('period_id')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'periods' => Period::query()->orderByDesc('start_year')->get(),
            'selectedPeriodId' => is_numeric($periodId) ? (int) $periodId : null,
        ]);
    }

    public function create(): View
    {
        return view('admin.organization.bidangs.form', [
            'bidang' => null,
            'periods' => $this->editablePeriods(),
        ]);
    }

    public function store(BidangRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $period = Period::query()->findOrFail($data['period_id']);
        abort_if($period->status === PeriodStatus::Archived, 403);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $bidang = Bidang::query()->create($data);

        $this->log($request, 'organization.bidang_created', "Bidang {$bidang->name} ditambahkan pada periode {$period->name}.");

        return redirect()->route('admin.bidangs.index')->with('status', 'Bidang berhasil ditambahkan.');
    }

    public function edit(Bidang $bidang): View
    {
        abort_if($bidang->period->status === PeriodStatus::Archived, 403);

        return view('admin.organization.bidangs.form', [
            'bidang' => $bidang,
            'periods' => collect(),
        ]);
    }

    public function update(BidangRequest $request, Bidang $bidang): RedirectResponse
    {
        abort_if($bidang->period->status === PeriodStatus::Archived, 403);
        $data = $request->validated();
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $bidang->update($data);

        $this->log($request, 'organization.bidang_updated', "Bidang {$bidang->name} diperbarui.");

        return redirect()->route('admin.bidangs.index')->with('status', 'Bidang berhasil diperbarui.');
    }

    public function destroy(Bidang $bidang): RedirectResponse
    {
        abort_if($bidang->period->status === PeriodStatus::Archived, 403);

        if ($bidang->members()->exists() || $bidang->programKerjas()->exists()) {
            throw ValidationException::withMessages([
                'bidang' => 'Bidang tidak dapat dihapus selama masih memiliki anggota atau program kerja.',
            ]);
        }

        $name = $bidang->name;
        $this->log(request(), 'organization.bidang_deleted', "Bidang {$name} dihapus.");
        $bidang->delete();

        return redirect()->route('admin.bidangs.index')->with('status', 'Bidang berhasil dihapus.');
    }

    private function editablePeriods()
    {
        return Period::query()
            ->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value])
            ->orderByDesc('start_year')
            ->get();
    }

    private function log(BidangRequest|Request $request, string $activity, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
