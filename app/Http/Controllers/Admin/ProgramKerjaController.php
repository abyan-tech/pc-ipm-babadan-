<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PeriodStatus;
use App\Enums\ProgramStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProgramKerjaRequest;
use App\Models\ActivityLog;
use App\Models\Bidang;
use App\Models\Period;
use App\Models\ProgramKerja;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgramKerjaController extends Controller
{
    public function index(): View
    {
        $periodId = request()->query('period_id');

        return view('admin.organization.programs.index', [
            'programs' => ProgramKerja::query()
                ->with(['period', 'bidang'])
                ->when(is_numeric($periodId), fn ($query) => $query->where('period_id', $periodId))
                ->orderByDesc('date')
                ->paginate(15)
                ->withQueryString(),
            'periods' => Period::query()->orderByDesc('start_year')->get(),
            'selectedPeriodId' => is_numeric($periodId) ? (int) $periodId : null,
        ]);
    }

    public function create(): View
    {
        return view('admin.organization.programs.form', [
            'program' => null,
            'periods' => $this->editablePeriods(),
            'bidangs' => Bidang::query()->with('period')->whereHas('period', function ($query) {
                $query->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value]);
            })->orderBy('period_id')->orderBy('sort_order')->get(),
            'statuses' => ProgramStatus::cases(),
        ]);
    }

    public function store(
        ProgramKerjaRequest $request,
        MediaUploadService $uploads,
    ): RedirectResponse {
        $data = $request->validated();
        $period = Period::query()->findOrFail($data['period_id']);
        abort_if($period->status === PeriodStatus::Archived, 403);

        $documentation = $request->file('documentation');
        unset($data['documentation']);
        if ($documentation !== null) {
            $data['documentation_path'] = $uploads->storePrivate($documentation, 'program-documentation');
        }

        $program = ProgramKerja::query()->create($data);
        $this->log($request, 'organization.program_created', "Program kerja {$program->name} ditambahkan.");

        return redirect()->route('admin.programs.index')->with('status', 'Program kerja berhasil ditambahkan.');
    }

    public function edit(ProgramKerja $program_kerja): View
    {
        abort_if($program_kerja->period->status === PeriodStatus::Archived, 403);

        return view('admin.organization.programs.form', [
            'program' => $program_kerja,
            'periods' => collect(),
            'bidangs' => Bidang::query()->where('period_id', $program_kerja->period_id)->orderBy('sort_order')->get(),
            'statuses' => ProgramStatus::cases(),
        ]);
    }

    public function documentation(ProgramKerja $program_kerja): StreamedResponse
    {
        abort_unless($program_kerja->documentation_path, 404);
        abort_unless(Storage::disk('local')->exists($program_kerja->documentation_path), 404);

        return Storage::disk('local')->download($program_kerja->documentation_path);
    }

    public function update(
        ProgramKerjaRequest $request,
        ProgramKerja $program_kerja,
        MediaUploadService $uploads,
    ): RedirectResponse {
        abort_if($program_kerja->period->status === PeriodStatus::Archived, 403);
        $data = $request->validated();
        $documentation = $request->file('documentation');
        unset($data['documentation']);
        $oldDocumentation = $program_kerja->documentation_path;

        if ($documentation !== null) {
            $data['documentation_path'] = $uploads->storePrivate($documentation, 'program-documentation');
        }

        $program_kerja->update($data);

        if ($documentation !== null) {
            $uploads->deletePrivate($oldDocumentation);
        }

        $this->log($request, 'organization.program_updated', "Program kerja {$program_kerja->name} diperbarui.");

        return redirect()->route('admin.programs.index')->with('status', 'Program kerja berhasil diperbarui.');
    }

    public function destroy(
        ProgramKerja $program_kerja,
        MediaUploadService $uploads,
    ): RedirectResponse {
        abort_if($program_kerja->period->status === PeriodStatus::Archived, 403);
        $name = $program_kerja->name;
        $documentation = $program_kerja->documentation_path;
        $this->log(request(), 'organization.program_deleted', "Program kerja {$name} dihapus.");
        $program_kerja->delete();
        $uploads->deletePrivate($documentation);

        return redirect()->route('admin.programs.index')->with('status', 'Program kerja berhasil dihapus.');
    }

    private function editablePeriods()
    {
        return Period::query()
            ->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value])
            ->orderByDesc('start_year')
            ->get();
    }

    private function log(
        ProgramKerjaRequest|Request $request,
        string $activity,
        string $description,
    ): void {
        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
