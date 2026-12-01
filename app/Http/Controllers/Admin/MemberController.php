<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\MemberRequest;
use App\Models\ActivityLog;
use App\Models\Bidang;
use App\Models\Member;
use App\Models\Period;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(): View
    {
        $periodId = request()->query('period_id');

        return view('admin.organization.members.index', [
            'members' => Member::query()
                ->with(['period', 'bidang'])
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
        return view('admin.organization.members.form', [
            'member' => null,
            'periods' => $this->editablePeriods(),
            'bidangs' => Bidang::query()->with('period')->whereHas('period', function ($query) {
                $query->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value]);
            })->orderBy('period_id')->orderBy('sort_order')->get(),
        ]);
    }

    public function store(MemberRequest $request, MediaUploadService $uploads): RedirectResponse
    {
        $data = $request->validated();
        $period = Period::query()->findOrFail($data['period_id']);
        abort_if($period->status === PeriodStatus::Archived, 403);

        $photo = $request->file('photo');
        unset($data['photo']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        if ($photo !== null) {
            $data['photo_path'] = $uploads->storePublic($photo, 'member-photos');
        }

        $member = Member::query()->create($data);
        $this->log($request, 'organization.member_created', "Anggota {$member->name} ditambahkan.");

        return redirect()->route('admin.members.index')->with('status', 'Anggota berhasil ditambahkan.');
    }

    public function edit(Member $member): View
    {
        abort_if($member->period->status === PeriodStatus::Archived, 403);

        return view('admin.organization.members.form', [
            'member' => $member,
            'periods' => collect(),
            'bidangs' => Bidang::query()->where('period_id', $member->period_id)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(
        MemberRequest $request,
        Member $member,
        MediaUploadService $uploads,
    ): RedirectResponse {
        abort_if($member->period->status === PeriodStatus::Archived, 403);
        $data = $request->validated();
        $photo = $request->file('photo');
        unset($data['photo']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $oldPhoto = $member->photo_path;

        if ($photo !== null) {
            $data['photo_path'] = $uploads->storePublic($photo, 'member-photos');
        }

        $member->update($data);

        if ($photo !== null) {
            $uploads->deletePublic($oldPhoto);
        }

        $this->log($request, 'organization.member_updated', "Data anggota {$member->name} diperbarui.");

        return redirect()->route('admin.members.index')->with('status', 'Anggota berhasil diperbarui.');
    }

    public function destroy(Member $member, MediaUploadService $uploads): RedirectResponse
    {
        abort_if($member->period->status === PeriodStatus::Archived, 403);
        $name = $member->name;
        $photo = $member->photo_path;
        $this->log(request(), 'organization.member_deleted', "Anggota {$name} dihapus.");
        $member->delete();
        $uploads->deletePublic($photo);

        return redirect()->route('admin.members.index')->with('status', 'Anggota berhasil dihapus.');
    }

    private function editablePeriods()
    {
        return Period::query()
            ->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value])
            ->orderByDesc('start_year')
            ->get();
    }

    private function log(MemberRequest|Request $request, string $activity, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
