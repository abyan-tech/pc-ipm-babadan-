<?php

namespace App\Http\Controllers;

use App\Enums\PeriodStatus;
use App\Models\Bidang;
use App\Models\Member;
use App\Models\Period;
use App\Models\ProgramKerja;
use App\Models\WebsiteSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('welcome', [
            'settings' => WebsiteSetting::query()->first(),
            'activePeriod' => Period::query()->where('status', PeriodStatus::Active->value)->first(),
            'programs' => ProgramKerja::query()
                ->published()
                ->whereHas('period', fn ($query) => $query->whereIn('status', [
                    PeriodStatus::Active->value,
                    PeriodStatus::Archived->value,
                ]))
                ->with(['period', 'bidang'])
                ->orderByDesc('date')
                ->limit(3)
                ->get(),
        ]);
    }

    public function profile(): View
    {
        return view('public.profile', ['settings' => WebsiteSetting::query()->first()]);
    }

    public function structure(Request $request): View
    {
        $periods = $this->publicPeriods()->orderByDesc('start_year')->get();
        $period = $this->selectedPeriod($request);
        $bidangs = $period
            ? $period->bidangs()
                ->with(['members' => fn ($query) => $query->orderBy('sort_order')->orderBy('name')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
            : collect();
        $leadershipMembers = $bidangs
            ->flatMap(fn (Bidang $bidang) => $bidang->members)
            ->filter(fn (Member $member) => $this->leadershipPositionPriority($member->position) !== null)
            ->sortBy(fn (Member $member) => [
                $this->leadershipPositionPriority($member->position),
                $member->sort_order,
                Str::lower($member->name),
            ])
            ->values();
        $chairperson = $leadershipMembers->first(
            fn (Member $member) => $this->leadershipPositionPriority($member->position) === 0,
        );
        $executiveOfficers = $leadershipMembers
            ->reject(fn (Member $member) => $chairperson !== null && $member->is($chairperson))
            ->values();
        $leadershipIds = $leadershipMembers->pluck('id')->all();
        $bidangs = $bidangs
            ->reject(fn (Bidang $bidang) => $bidang->members->isNotEmpty()
                && $bidang->members->every(fn (Member $member) => in_array($member->id, $leadershipIds, true)))
            ->values();

        $bidangs->each(function (Bidang $bidang) use ($leadershipIds): void {
            $members = $bidang->members
                ->reject(fn (Member $member) => in_array($member->id, $leadershipIds, true))
                ->sortBy(fn (Member $member) => [
                    $this->departmentPositionPriority($member->position),
                    $member->sort_order,
                    Str::lower($member->name),
                ])
                ->values();

            $bidang->setRelation('members', $members);
        });

        return view('public.structure', compact(
            'periods',
            'period',
            'bidangs',
            'chairperson',
            'executiveOfficers',
        ));
    }

    public function programs(Request $request): View
    {
        $periods = $this->publicPeriods()->orderByDesc('start_year')->get();
        $period = $this->selectedPeriod($request);
        $programs = ProgramKerja::query()
            ->published()
            ->whereHas('period', fn ($query) => $query->whereIn('status', [
                PeriodStatus::Active->value,
                PeriodStatus::Archived->value,
            ]))
            ->with(['period', 'bidang'])
            ->when($period, fn (Builder $query) => $query->where('period_id', $period->id))
            ->orderByDesc('date')
            ->paginate(12)
            ->withQueryString();

        return view('public.programs', compact('periods', 'period', 'programs'));
    }

    public function programDocumentation(ProgramKerja $program_kerja): StreamedResponse
    {
        abort_unless(
            $program_kerja->published
                && in_array($program_kerja->period->status, [PeriodStatus::Active, PeriodStatus::Archived], true)
                && $program_kerja->documentation_path,
            404,
        );
        abort_unless(Storage::disk('local')->exists($program_kerja->documentation_path), 404);

        return Storage::disk('local')->download($program_kerja->documentation_path);
    }

    private function publicPeriods(): Builder
    {
        return Period::query()->whereIn('status', [
            PeriodStatus::Active->value,
            PeriodStatus::Archived->value,
        ]);
    }

    private function selectedPeriod(Request $request): ?Period
    {
        if ($request->filled('period_id')) {
            return $this->publicPeriods()->findOrFail($request->integer('period_id'));
        }

        return $this->publicPeriods()->where('status', PeriodStatus::Active->value)->first();
    }

    private function leadershipPositionPriority(string $position): ?int
    {
        $position = Str::lower(Str::squish($position));

        return match (true) {
            Str::startsWith($position, 'ketua umum') => 0,
            Str::startsWith($position, 'sekretaris umum') => 1,
            Str::startsWith($position, 'bendahara umum') => 2,
            default => null,
        };
    }

    private function departmentPositionPriority(string $position): int
    {
        $position = Str::lower(Str::squish($position));

        return match (true) {
            Str::startsWith($position, 'ketua') => 0,
            Str::startsWith($position, 'sekretaris') => 1,
            default => 2,
        };
    }
}
