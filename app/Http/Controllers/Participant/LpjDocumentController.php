<?php

namespace App\Http\Controllers\Participant;

use App\Enums\LpjDocumentStatus;
use App\Http\Controllers\Controller;
use App\Models\LpjDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LpjDocumentController extends Controller
{
    public function index(): View
    {
        return view('participant.lpj.index', [
            'documents' => LpjDocument::query()
                ->with('period')
                ->where('status', LpjDocumentStatus::Published->value)
                ->latest('published_at')
                ->paginate(15),
        ]);
    }

    public function download(LpjDocument $lpj_document): StreamedResponse
    {
        abort_unless($lpj_document->status === LpjDocumentStatus::Published, 404);
        Gate::authorize('view', $lpj_document);
        abort_unless(Storage::disk('local')->exists($lpj_document->file_path), 404);

        return Storage::disk('local')->download(
            $lpj_document->file_path,
            $lpj_document->original_file_name,
            ['Cache-Control' => 'private, no-store'],
        );
    }
}
