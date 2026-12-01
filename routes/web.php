<?php

use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Admin\BidangController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\ElectionController as AdminElectionController;
use App\Http\Controllers\Admin\LpjDocumentController as AdminLpjDocumentController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MusycabController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\ParticipantVerificationController;
use App\Http\Controllers\Admin\PeriodController;
use App\Http\Controllers\Admin\ProgramKerjaController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\Participant\ElectionController as ParticipantElectionController;
use App\Http\Controllers\Participant\LpjDocumentController as ParticipantLpjDocumentController;
use App\Http\Controllers\Participant\RegistrationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/profil', [PublicSiteController::class, 'profile'])->name('public.profile');
Route::get('/struktur', [PublicSiteController::class, 'structure'])->name('public.structure');
Route::get('/program-kerja', [PublicSiteController::class, 'programs'])->name('public.programs');
Route::get('/program-kerja/{program_kerja}/dokumentasi', [PublicSiteController::class, 'programDocumentation'])
    ->name('public.programs.documentation');

Route::get('/dashboard', function () {
    $user = request()->user();

    if ($user->hasRole(UserRole::Superadmin, UserRole::Admin)) {
        return redirect()->route('admin.dashboard');
    }

    abort_unless($user->hasRole(UserRole::Participant), 403);

    return redirect()->route(
        $user->verification_status === VerificationStatus::Approved
            ? 'participant.dashboard'
            : 'participant.status',
    );
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'role:superadmin,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        $pendingParticipantCount = request()->user()->hasPermission('participants.view')
            ? User::query()
                ->where('role', UserRole::Participant->value)
                ->where('verification_status', VerificationStatus::Pending->value)
                ->count()
            : null;

        return view('admin.dashboard', compact('pendingParticipantCount'));
    })->name('dashboard');

    Route::middleware('role:superadmin')->group(function () {
        Route::get('/operators', [OperatorController::class, 'index'])->name('operators.index');
        Route::get('/operators/create', [OperatorController::class, 'create'])->name('operators.create');
        Route::post('/operators', [OperatorController::class, 'store'])->name('operators.store');
        Route::get('/operators/{operator}/edit', [OperatorController::class, 'edit'])->name('operators.edit');
        Route::put('/operators/{operator}', [OperatorController::class, 'update'])->name('operators.update');
        Route::delete('/operators/{operator}', [OperatorController::class, 'destroy'])->name('operators.destroy');
        Route::post('/operators/{operator}/presets/{preset}', [OperatorController::class, 'assignPreset'])
            ->name('operators.presets.store');
        Route::delete('/operators/{operator}/presets/{preset}', [OperatorController::class, 'removePreset'])
            ->name('operators.presets.destroy');
        Route::put('/operators/{operator}/permissions/{permission}', [OperatorController::class, 'setPermission'])
            ->name('operators.permissions.update');
        Route::delete('/operators/{operator}/permissions/{permission}', [OperatorController::class, 'removePermissionOverride'])
            ->name('operators.permissions.destroy');
    });

    Route::middleware('can:manage,App\Models\Period')->group(function () {
        Route::resource('periods', PeriodController::class)->except(['show', 'destroy']);
        Route::post('/periods/{period}/activate', [PeriodController::class, 'activate'])->name('periods.activate');
        Route::post('/periods/{period}/archive', [PeriodController::class, 'archive'])->name('periods.archive');
        Route::delete('/periods/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');
    });

    Route::middleware('permission:organization.manage')->group(function () {
        Route::resource('bidangs', BidangController::class)->except('show');
    });

    Route::middleware('permission:members.manage')->group(function () {
        Route::resource('members', MemberController::class)->except('show');
    });

    Route::middleware('permission:programs.manage')->group(function () {
        Route::resource('programs', ProgramKerjaController::class)
            ->parameters(['programs' => 'program_kerja'])
            ->except('show');
        Route::get('/programs/{program_kerja}/documentation', [ProgramKerjaController::class, 'documentation'])
            ->name('programs.documentation');
    });

    Route::middleware('permission:website.settings.manage')->group(function () {
        Route::get('/website-settings', [WebsiteSettingController::class, 'edit'])->name('website-settings.edit');
        Route::put('/website-settings', [WebsiteSettingController::class, 'update'])->name('website-settings.update');
    });

    Route::get('/lpj', [AdminLpjDocumentController::class, 'index'])
        ->middleware('can:viewAny,App\Models\LpjDocument')
        ->name('lpj.index');
    Route::get('/lpj/create', [AdminLpjDocumentController::class, 'create'])
        ->middleware('can:create,App\Models\LpjDocument')
        ->name('lpj.create');
    Route::post('/lpj', [AdminLpjDocumentController::class, 'store'])
        ->middleware('can:create,App\Models\LpjDocument')
        ->name('lpj.store');
    Route::get('/lpj/{lpj_document}/edit', [AdminLpjDocumentController::class, 'edit'])
        ->middleware('can:update,lpj_document')
        ->name('lpj.edit');
    Route::put('/lpj/{lpj_document}', [AdminLpjDocumentController::class, 'update'])
        ->middleware('can:update,lpj_document')
        ->name('lpj.update');
    Route::delete('/lpj/{lpj_document}', [AdminLpjDocumentController::class, 'destroy'])
        ->middleware('can:delete,lpj_document')
        ->name('lpj.destroy');
    Route::get('/lpj/{lpj_document}/download', [AdminLpjDocumentController::class, 'download'])
        ->middleware('can:view,lpj_document')
        ->name('lpj.download');
    Route::post('/lpj/{lpj_document}/reviews', [AdminLpjDocumentController::class, 'review'])
        ->middleware('can:review,lpj_document')
        ->name('lpj.reviews.store');
    Route::get('/lpj/{lpj_document}', [AdminLpjDocumentController::class, 'show'])
        ->middleware('can:view,lpj_document')
        ->name('lpj.show');

    Route::middleware('permission:musycab.manage')->group(function () {
        Route::resource('musycabs', MusycabController::class)->except('show');
    });

    Route::middleware('permission:candidates.manage')->group(function () {
        Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
        Route::get('/musycabs/{musycab}/candidates', [CandidateController::class, 'forMusycab'])
            ->name('musycabs.candidates.show');
        Route::get('/musycabs/{musycab}/candidates/create', [CandidateController::class, 'create'])
            ->name('musycabs.candidates.create');
        Route::post('/musycabs/{musycab}/candidates', [CandidateController::class, 'store'])
            ->name('musycabs.candidates.store');
        Route::get('/musycabs/{musycab}/candidates/{candidate}/edit', [CandidateController::class, 'edit'])
            ->name('musycabs.candidates.edit');
        Route::put('/musycabs/{musycab}/candidates/{candidate}', [CandidateController::class, 'update'])
            ->name('musycabs.candidates.update');
        Route::delete('/musycabs/{musycab}/candidates/{candidate}', [CandidateController::class, 'destroy'])
            ->name('musycabs.candidates.destroy');
    });

    Route::middleware('permission:elections.manage')->group(function () {
        Route::get('/elections/create', [AdminElectionController::class, 'create'])->name('elections.create');
        Route::post('/elections', [AdminElectionController::class, 'store'])->name('elections.store');
        Route::get('/elections/{election}/edit', [AdminElectionController::class, 'edit'])->name('elections.edit');
        Route::put('/elections/{election}', [AdminElectionController::class, 'update'])->name('elections.update');
        Route::delete('/elections/{election}', [AdminElectionController::class, 'destroy'])->name('elections.destroy');
        Route::post('/elections/{election}/open', [AdminElectionController::class, 'open'])->name('elections.open');
        Route::post('/elections/{election}/close', [AdminElectionController::class, 'close'])->name('elections.close');
        Route::post('/elections/{election}/publish', [AdminElectionController::class, 'publish'])->name('elections.publish');
        Route::post('/elections/{election}/resolve-tie', [AdminElectionController::class, 'resolveTie'])
            ->middleware('role:superadmin')
            ->name('elections.resolve-tie');
    });

    Route::get('/elections', [AdminElectionController::class, 'index'])->name('elections.index');
    Route::get('/elections/{election}/results', [AdminElectionController::class, 'results'])
        ->middleware('permission:elections.results.view_aggregate')
        ->name('elections.results');
    Route::get('/elections/{election}/votes', [AdminElectionController::class, 'votes'])
        ->middleware(['role:superadmin', 'permission:votes.view_details'])
        ->name('elections.votes');

    Route::middleware('permission:participants.view')->group(function () {
        Route::get('/participants', [ParticipantVerificationController::class, 'index'])->name('participants.index');
        Route::get('/participants/{participant}', [ParticipantVerificationController::class, 'show'])->name('participants.show');
        Route::get('/participants/{participant}/photo', [ParticipantVerificationController::class, 'photo'])
            ->name('participants.photo');
    });

    Route::middleware('permission:participants.verify')->group(function () {
        Route::post('/participants/{participant}/approve', [ParticipantVerificationController::class, 'approve'])
            ->name('participants.approve');
        Route::post('/participants/{participant}/reject', [ParticipantVerificationController::class, 'reject'])
            ->name('participants.reject');
    });
});

Route::middleware(['auth', 'role:participant'])->prefix('peserta')->name('participant.')->group(function () {
    Route::get('/status', [RegistrationController::class, 'status'])->name('status');
    Route::get('/registrasi/edit', [RegistrationController::class, 'edit'])->name('registration.edit');
    Route::put('/registrasi', [RegistrationController::class, 'update'])->name('registration.update');

    Route::middleware('participant.approved')->group(function () {
        Route::view('/', 'participant.dashboard')->name('dashboard');
        Route::get('/lpj', [ParticipantLpjDocumentController::class, 'index'])->name('lpj.index');
        Route::get('/lpj/{lpj_document}/download', [ParticipantLpjDocumentController::class, 'download'])
            ->name('lpj.download');
        Route::get('/pemilihan', [ParticipantElectionController::class, 'index'])->name('elections.index');
        Route::get('/pemilihan/{election}', [ParticipantElectionController::class, 'show'])->name('elections.show');
        Route::post('/pemilihan/{election}/vote', [ParticipantElectionController::class, 'vote'])->name('elections.vote');
        Route::get('/pemilihan/{election}/hasil', [ParticipantElectionController::class, 'results'])
            ->name('elections.results');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';
