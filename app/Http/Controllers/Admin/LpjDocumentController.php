<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LpjDocumentStatus;
use App\Enums\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLpjDocumentRequest;
use App\Http\Requests\StoreLpjReviewRequest;
use App\Http\Requests\UpdateLpjDocumentRequest;
use App\Models\ActivityLog;
use App\Models\LpjDocument;
use App\Models\Period;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LpjDocumentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        return view('admin.lpj.index', [
            'documents' => LpjDocument::query()
                ->with(['period', 'uploadedBy:id,name'])
                ->when($filters['period_id'] ?? null, fn ($query, int $periodId) => $query->where('period_id', $periodId))
                ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'periods' => Period::query()->orderByDesc('start_year')->get(),
            'selectedPeriodId' => $filters['period_id'] ?? '',
            'selectedStatus' => $filters['status'] ?? '',
        ]);
    }

    public function create(): View
    {
        return view('admin.lpj.form', [
            'document' => null,
            'periods' => Period::query()
                ->whereIn('status', [PeriodStatus::Draft->value, PeriodStatus::Active->value])
                ->orderByDesc('start_year')
                ->get(),
            'statuses' => LpjDocumentStatus::cases(),
        ]);
    }

    public function store(
        StoreLpjDocumentRequest $request,
        MediaUploadService $uploads,
    ): RedirectResponse {
        $data = $request->validated();
        $period = Period::query()->findOrFail($data['period_id']);
        abort_if($period->status === PeriodStatus::Archived, 403);

        $file = $request->file('document');
        unset($data['document']);
        $status = LpjDocumentStatus::from($data['status']);
        $document = LpjDocument::query()->create([
            ...$data,
            'file_path' => $uploads->storePrivate($file, 'lpj-documents'),
            'original_file_name' => $this->originalFileName($file),
            'uploaded_by' => $request->user()->id,
            'published_at' => $status === LpjDocumentStatus::Published ? now() : null,
        ]);

        $this->log($request, 'lpj.document_created', "Dokumen LPJ {$document->title} ditambahkan.");

        return redirect()->route('admin.lpj.index')->with('status', 'Dokumen LPJ berhasil ditambahkan.');
    }

    public function show(LpjDocument $lpj_document): View
    {
        Gate::authorize('view', $lpj_document);
        $lpj_document->load(['period', 'uploadedBy:id,name', 'reviews.reviewer:id,name']);

        return view('admin.lpj.show', ['document' => $lpj_document]);
    }

    public function edit(LpjDocument $lpj_document): View
    {
        Gate::authorize('update', $lpj_document);

        return view('admin.lpj.form', [
            'document' => $lpj_document->load('period'),
            'periods' => collect(),
            'statuses' => LpjDocumentStatus::cases(),
        ]);
    }

    public function update(
        UpdateLpjDocumentRequest $request,
        LpjDocument $lpj_document,
        MediaUploadService $uploads,
    ): RedirectResponse {
        Gate::authorize('update', $lpj_document);
        $data = $request->validated();
        $file = $request->file('document');
        unset($data['document']);

        $status = LpjDocumentStatus::from($data['status']);
        $data['published_at'] = $status === LpjDocumentStatus::Published
            ? ($lpj_document->published_at ?? now())
            : null;
        $oldPath = $lpj_document->file_path;

        if ($file !== null) {
            $data['file_path'] = $uploads->storePrivate($file, 'lpj-documents');
            $data['original_file_name'] = $this->originalFileName($file);
        }

        $lpj_document->update($data);

        if ($file !== null) {
            $uploads->deletePrivate($oldPath);
        }

        $this->log($request, 'lpj.document_updated', "Dokumen LPJ {$lpj_document->title} diperbarui.");

        return redirect()->route('admin.lpj.show', $lpj_document)->with('status', 'Dokumen LPJ berhasil diperbarui.');
    }

    public function download(LpjDocument $lpj_document): StreamedResponse
    {
        Gate::authorize('view', $lpj_document);
        abort_unless(Storage::disk('local')->exists($lpj_document->file_path), 404);

        return Storage::disk('local')->download(
            $lpj_document->file_path,
            $lpj_document->original_file_name,
            ['Cache-Control' => 'private, no-store'],
        );
    }

    public function review(
        StoreLpjReviewRequest $request,
        LpjDocument $lpj_document,
    ): RedirectResponse {
        Gate::authorize('review', $lpj_document);
        $lpj_document->reviews()->create([
            'reviewer_id' => $request->user()->id,
            'note' => $request->validated('note'),
        ]);

        $this->log($request, 'lpj.review_added', "Catatan pemeriksaan ditambahkan pada dokumen LPJ ID {$lpj_document->id}.");

        return redirect()->route('admin.lpj.show', $lpj_document)->with('status', 'Catatan pemeriksaan berhasil disimpan.');
    }

    public function destroy(
        Request $request,
        LpjDocument $lpj_document,
        MediaUploadService $uploads,
    ): RedirectResponse {
        Gate::authorize('delete', $lpj_document);
        $filePath = $lpj_document->file_path;
        $title = $lpj_document->title;
        $lpj_document->delete();
        $uploads->deletePrivate($filePath);

        $this->log($request, 'lpj.document_deleted', "Dokumen LPJ {$title} dihapus.");

        return redirect()->route('admin.lpj.index')->with('status', 'Dokumen LPJ berhasil dihapus.');
    }

    private function log(Request $request, string $activity, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }

    private function originalFileName(UploadedFile $file): string
    {
        return Str::limit(
            basename(str_replace('\\', '/', $file->getClientOriginalName())),
            255,
            '',
        );
    }
}
