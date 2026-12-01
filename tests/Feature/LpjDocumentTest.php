<?php

namespace Tests\Feature;

use App\Enums\LpjDocumentStatus;
use App\Enums\PeriodStatus;
use App\Enums\PermissionEffect;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\LpjDocument;
use App\Models\Period;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\User;
use App\Services\MediaUploadService;
use App\Services\PeriodService;
use App\Services\PermissionManagementService;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LpjDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_lpj_operator_can_publish_documents_and_only_approved_participants_can_download_them(): void
    {
        Storage::fake('local');
        [$superadmin, $operator] = $this->createOperator('operator-lpj');
        $period = $this->createPeriod('Periode LPJ', PeriodStatus::Active);

        $this->get(route('participant.lpj.index'))->assertRedirect(route('login'));
        $this->actingAs($operator)->get(route('admin.lpj.create'))->assertOk();

        $this->actingAs($operator)
            ->post(route('admin.lpj.store'), [
                'period_id' => $period->id,
                'title' => 'LPJ Draft',
                'description' => 'Belum diterbitkan.',
                'status' => LpjDocumentStatus::Draft->value,
                'document' => UploadedFile::fake()->create('lpj-draft.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.lpj.index'));

        $draft = LpjDocument::query()->where('title', 'LPJ Draft')->firstOrFail();
        Storage::disk('local')->assertExists($draft->file_path);
        $this->assertNull($draft->published_at);
        $this->actingAs($operator)->get(route('admin.lpj.edit', $draft))->assertOk();

        $this->actingAs($operator)
            ->post(route('admin.lpj.store'), [
                'period_id' => $period->id,
                'title' => 'LPJ Terbit',
                'description' => 'Laporan yang sudah diterbitkan.',
                'status' => LpjDocumentStatus::Published->value,
                'document' => UploadedFile::fake()->create('lpj-terbit.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.lpj.index'));

        $published = LpjDocument::query()->where('title', 'LPJ Terbit')->firstOrFail();
        $this->assertNotNull($published->published_at);

        $pendingParticipant = $this->createParticipant(VerificationStatus::Pending);
        $this->actingAs($pendingParticipant)
            ->get(route('participant.lpj.index'))
            ->assertRedirect(route('participant.status'));

        $participant = $this->createParticipant(VerificationStatus::Approved);
        $this->actingAs($participant)
            ->get(route('participant.lpj.index'))
            ->assertOk()
            ->assertSee('LPJ Terbit')
            ->assertDontSee('LPJ Draft')
            ->assertDontSee('Belum diterbitkan.');

        $this->actingAs($participant)
            ->get(route('participant.lpj.download', $published))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');
        $this->actingAs($participant)
            ->get(route('participant.lpj.download', $draft))
            ->assertNotFound();

        $this->actingAs($operator)
            ->post(route('admin.lpj.reviews.store', $published), ['note' => 'Periksa kembali halaman lampiran.'])
            ->assertRedirect(route('admin.lpj.show', $published));

        $this->actingAs($operator)
            ->get(route('admin.lpj.show', $published))
            ->assertOk()
            ->assertSee('Periksa kembali halaman lampiran.');
        $this->actingAs($participant)
            ->get(route('participant.lpj.index'))
            ->assertDontSee('Periksa kembali halaman lampiran.');

        $this->actingAs($superadmin)->get(route('admin.lpj.index'))->assertOk();
    }

    public function test_lpj_review_permission_can_read_and_comment_but_cannot_manage_documents(): void
    {
        Storage::fake('local');
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $reviewer = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $permission = Permission::query()->where('key', 'lpj.review')->firstOrFail();
        app(PermissionManagementService::class)->setOverride(
            $superadmin,
            $reviewer,
            $permission,
            PermissionEffect::Allow,
        );

        $document = $this->createDocument($this->createPeriod('Periode Pemeriksaan', PeriodStatus::Active));

        $this->actingAs($reviewer)->get(route('admin.lpj.index'))->assertOk();
        $this->actingAs($reviewer)->get(route('admin.lpj.show', $document))->assertOk();
        $this->actingAs($reviewer)->get(route('admin.lpj.create'))->assertForbidden();
        $this->actingAs($reviewer)->post(route('admin.lpj.reviews.store', $document), [
            'note' => 'Catatan untuk operator.',
        ])->assertRedirect(route('admin.lpj.show', $document));
    }

    public function test_lpj_upload_and_changes_are_blocked_for_archived_periods(): void
    {
        Storage::fake('local');
        [, $operator] = $this->createOperator('operator-lpj');
        $period = $this->createPeriod('Periode Arsip LPJ', PeriodStatus::Archived);

        $this->actingAs($operator)
            ->post(route('admin.lpj.store'), [
                'period_id' => $period->id,
                'title' => 'LPJ Periode Arsip',
                'status' => LpjDocumentStatus::Draft->value,
                'document' => UploadedFile::fake()->create('lpj.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $document = $this->createDocument($period);
        $this->actingAs($operator)->get(route('admin.lpj.edit', $document))->assertForbidden();
        $this->actingAs($operator)->delete(route('admin.lpj.destroy', $document))->assertForbidden();
    }

    public function test_operator_can_replace_and_delete_lpj_files(): void
    {
        Storage::fake('local');
        [, $operator] = $this->createOperator('operator-lpj');
        $period = $this->createPeriod('Periode Kelola LPJ', PeriodStatus::Active);

        $this->actingAs($operator)
            ->post(route('admin.lpj.store'), [
                'period_id' => $period->id,
                'title' => 'LPJ Awal',
                'status' => LpjDocumentStatus::Draft->value,
                'document' => UploadedFile::fake()->create('awal.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.lpj.index'));

        $document = LpjDocument::query()->where('title', 'LPJ Awal')->firstOrFail();
        $oldPath = $document->file_path;

        $this->actingAs($operator)
            ->put(route('admin.lpj.update', $document), [
                'title' => 'LPJ Diperbarui',
                'description' => 'Berkas telah diperbarui.',
                'status' => LpjDocumentStatus::Published->value,
                'document' => UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.lpj.show', $document));

        $document->refresh();
        $this->assertNotSame($oldPath, $document->file_path);
        $this->assertSame(LpjDocumentStatus::Published, $document->status);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($document->file_path);

        $this->actingAs($operator)
            ->delete(route('admin.lpj.destroy', $document))
            ->assertRedirect(route('admin.lpj.index'));
        $this->assertDatabaseMissing('lpj_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_deleting_a_period_also_removes_private_lpj_files(): void
    {
        Storage::fake('local');
        $superadmin = $this->createSuperadmin();
        $period = $this->createPeriod('Periode Dihapus', PeriodStatus::Draft);
        $document = $this->createDocument($period);

        app(PeriodService::class)->delete($superadmin, $period, app(MediaUploadService::class));

        $this->assertDatabaseMissing('lpj_documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    private function createOperator(string $presetSlug): array
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $preset = PermissionPreset::query()->where('slug', $presetSlug)->firstOrFail();
        app(PermissionManagementService::class)->assignPreset($superadmin, $operator, $preset);

        return [$superadmin, $operator];
    }

    private function createSuperadmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);
    }

    private function createParticipant(VerificationStatus $status): User
    {
        return User::factory()->create([
            'role' => UserRole::Participant,
            'verification_status' => $status,
        ]);
    }

    private function createPeriod(string $name, PeriodStatus $status): Period
    {
        $period = new Period;
        $period->forceFill([
            'name' => $name,
            'start_year' => 2026,
            'end_year' => 2028,
            'status' => $status,
        ]);
        $period->save();

        return $period;
    }

    private function createDocument(Period $period): LpjDocument
    {
        Storage::disk('local')->put('lpj-documents/test.pdf', 'private PDF');

        return LpjDocument::query()->create([
            'period_id' => $period->id,
            'title' => 'Laporan Pertanggungjawaban',
            'description' => 'Ringkasan laporan.',
            'file_path' => 'lpj-documents/test.pdf',
            'original_file_name' => 'laporan.pdf',
            'status' => LpjDocumentStatus::Published,
            'uploaded_by' => null,
            'published_at' => now(),
        ]);
    }
}
