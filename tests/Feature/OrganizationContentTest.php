<?php

namespace Tests\Feature;

use App\Enums\PeriodStatus;
use App\Enums\PermissionEffect;
use App\Enums\ProgramStatus;
use App\Enums\UserRole;
use App\Models\Bidang;
use App\Models\Member;
use App\Models\Period;
use App\Models\Permission;
use App\Models\ProgramKerja;
use App\Models\User;
use App\Services\PermissionManagementService;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_manage_organization_content_and_public_sees_only_published_programs(): void
    {
        $superadmin = $this->createSuperadmin();
        $period = $this->createPeriod('Periode Aktif', PeriodStatus::Active);

        $this->actingAs($superadmin)
            ->post(route('admin.bidangs.store'), [
                'period_id' => $period->id,
                'name' => 'Bidang Kaderisasi',
                'description' => 'Deskripsi bidang.',
            ])
            ->assertRedirect(route('admin.bidangs.index'));

        $bidang = Bidang::query()->where('name', 'Bidang Kaderisasi')->firstOrFail();

        $this->actingAs($superadmin)
            ->post(route('admin.members.store'), [
                'period_id' => $period->id,
                'bidang_id' => $bidang->id,
                'name' => 'Nama Anggota',
                'position' => 'Ketua Bidang',
                'short_description' => 'Keterangan anggota.',
            ])
            ->assertRedirect(route('admin.members.index'));

        $this->actingAs($superadmin)
            ->post(route('admin.programs.store'), [
                'period_id' => $period->id,
                'bidang_id' => $bidang->id,
                'name' => 'Program Draft',
                'description' => 'Belum untuk publik.',
                'date' => now()->toDateString(),
                'status' => ProgramStatus::Planned->value,
                'published' => '0',
            ])
            ->assertRedirect(route('admin.programs.index'));

        $this->actingAs($superadmin)
            ->post(route('admin.programs.store'), [
                'period_id' => $period->id,
                'bidang_id' => $bidang->id,
                'name' => 'Program Publik',
                'description' => 'Program yang boleh dilihat.',
                'date' => now()->toDateString(),
                'status' => ProgramStatus::InProgress->value,
                'published' => '1',
            ])
            ->assertRedirect(route('admin.programs.index'));

        $this->get(route('public.structure'))
            ->assertOk()
            ->assertSee('Nama Anggota')
            ->assertSee('Bidang Kaderisasi');

        $this->get(route('public.programs'))
            ->assertOk()
            ->assertSee('Program Publik')
            ->assertDontSee('Program Draft');
    }

    public function test_public_structure_orders_executive_and_department_roles_and_shows_member_details(): void
    {
        $period = $this->createPeriod('Periode Struktur', PeriodStatus::Active);
        $leadership = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Pimpinan Cabang',
        ]);
        $department = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Bidang Kaderisasi',
        ]);

        Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $leadership->id,
            'name' => 'Ketua Cabang',
            'position' => 'Ketua Umum',
            'photo_path' => 'member-photos/ketua.jpg',
            'short_description' => 'Deskripsi ketua cabang.',
            'instagram_url' => 'https://instagram.com/ketua',
            'sort_order' => 30,
        ]);
        Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $leadership->id,
            'name' => 'Sekretaris Cabang',
            'position' => 'Sekretaris Umum',
            'sort_order' => 20,
        ]);
        Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $leadership->id,
            'name' => 'Bendahara Cabang',
            'position' => 'Bendahara Umum',
            'sort_order' => 10,
        ]);
        Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $department->id,
            'name' => 'Anggota Kaderisasi',
            'position' => 'Anggota',
            'sort_order' => 1,
        ]);
        Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $department->id,
            'name' => 'Sekretaris Kaderisasi',
            'position' => 'Sekretaris Bidang',
            'sort_order' => 99,
        ]);
        Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $department->id,
            'name' => 'Ketua Kaderisasi',
            'position' => 'Ketua Bidang',
            'sort_order' => 100,
        ]);

        $this->get(route('public.structure'))
            ->assertOk()
            ->assertSeeInOrder([
                'Ketua Umum',
                'Ketua Cabang',
                'Sekretaris Umum',
                'Sekretaris Cabang',
                'Bendahara Umum',
                'Bendahara Cabang',
                'Bidang Kaderisasi',
                'Ketua Bidang',
                'Ketua Kaderisasi',
                'Sekretaris Bidang',
                'Sekretaris Kaderisasi',
                'Anggota Kaderisasi',
            ])
            ->assertSee('Deskripsi ketua cabang.')
            ->assertSee('storage/member-photos/ketua.jpg')
            ->assertSee('https://instagram.com/ketua');
    }

    public function test_member_photo_upload_accepts_20mb_and_rejects_larger_files(): void
    {
        Storage::fake('public');
        $superadmin = $this->createSuperadmin();
        $period = $this->createPeriod('Periode Foto Anggota', PeriodStatus::Active);
        $bidang = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Bidang Foto',
        ]);

        $this->actingAs($superadmin)
            ->post(route('admin.members.store'), [
                'period_id' => $period->id,
                'bidang_id' => $bidang->id,
                'name' => 'Anggota Foto Besar',
                'position' => 'Anggota',
                'photo' => UploadedFile::fake()->image('foto.jpg')->size(20 * 1024),
            ])
            ->assertRedirect(route('admin.members.index'));

        $member = Member::query()->where('name', 'Anggota Foto Besar')->firstOrFail();
        $this->assertNotNull($member->photo_path);
        Storage::disk('public')->assertExists($member->photo_path);

        $this->actingAs($superadmin)
            ->from(route('admin.members.create'))
            ->post(route('admin.members.store'), [
                'period_id' => $period->id,
                'bidang_id' => $bidang->id,
                'name' => 'Anggota Foto Terlalu Besar',
                'position' => 'Anggota',
                'photo' => UploadedFile::fake()->image('foto-terlalu-besar.jpg')->size((20 * 1024) + 1),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseMissing('members', ['name' => 'Anggota Foto Terlalu Besar']);
    }

    public function test_admin_permissions_are_enforced_on_backend_routes(): void
    {
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);

        $this->actingAs($operator)->get(route('admin.bidangs.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.members.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.programs.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.website-settings.edit'))->assertForbidden();
    }

    public function test_members_and_programs_cannot_reference_a_different_periods_bidang(): void
    {
        $superadmin = $this->createSuperadmin();
        $firstPeriod = $this->createPeriod('Periode Satu', PeriodStatus::Active);
        $secondPeriod = $this->createPeriod('Periode Dua', PeriodStatus::Draft);
        $bidang = Bidang::query()->create([
            'period_id' => $firstPeriod->id,
            'name' => 'Bidang Satu',
        ]);

        $this->actingAs($superadmin)
            ->from(route('admin.members.create'))
            ->post(route('admin.members.store'), [
                'period_id' => $secondPeriod->id,
                'bidang_id' => $bidang->id,
                'name' => 'Anggota Salah Periode',
                'position' => 'Anggota',
            ])
            ->assertSessionHasErrors('bidang_id');

        $this->actingAs($superadmin)
            ->from(route('admin.programs.create'))
            ->post(route('admin.programs.store'), [
                'period_id' => $secondPeriod->id,
                'bidang_id' => $bidang->id,
                'name' => 'Program Salah Periode',
                'description' => 'Periode dan bidang tidak cocok.',
                'date' => now()->toDateString(),
                'status' => ProgramStatus::Planned->value,
                'published' => '0',
            ])
            ->assertSessionHasErrors('bidang_id');

        $this->assertDatabaseMissing('members', ['name' => 'Anggota Salah Periode']);
        $this->assertDatabaseMissing('program_kerjas', ['name' => 'Program Salah Periode']);
    }

    public function test_database_rejects_a_member_linked_to_a_bidang_from_another_period(): void
    {
        $firstPeriod = $this->createPeriod('Periode Pertama', PeriodStatus::Active);
        $secondPeriod = $this->createPeriod('Periode Kedua', PeriodStatus::Draft);
        $bidang = Bidang::query()->create([
            'period_id' => $firstPeriod->id,
            'name' => 'Bidang Berbeda Periode',
        ]);

        $this->expectException(QueryException::class);

        Member::query()->create([
            'period_id' => $secondPeriod->id,
            'bidang_id' => $bidang->id,
            'name' => 'Anggota tidak valid',
            'position' => 'Anggota',
        ]);
    }

    public function test_program_documentation_upload_is_saved_and_linked_for_published_content(): void
    {
        Storage::fake('local');
        $superadmin = $this->createSuperadmin();
        $period = $this->createPeriod('Periode Dokumentasi', PeriodStatus::Active);
        $bidang = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Bidang Dokumentasi',
        ]);

        $this->actingAs($superadmin)
            ->post(route('admin.programs.store'), [
                'period_id' => $period->id,
                'bidang_id' => $bidang->id,
                'name' => 'Program dengan Dokumen',
                'description' => 'Informasi program dan lampiran.',
                'date' => now()->toDateString(),
                'status' => ProgramStatus::Planned->value,
                'published' => '1',
                'documentation' => UploadedFile::fake()->create('dokumentasi.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.programs.index'));

        $program = ProgramKerja::query()->where('name', 'Program dengan Dokumen')->firstOrFail();
        $this->assertNotNull($program->documentation_path);
        Storage::disk('local')->assertExists($program->documentation_path);

        $this->get(route('public.programs'))
            ->assertOk()
            ->assertSee('Program dengan Dokumen')
            ->assertSee(route('public.programs.documentation', $program));
        $this->get(route('public.programs.documentation', $program))->assertOk();

        $unpublishedDocumentPath = 'program-documentation/unpublished.pdf';
        Storage::disk('local')->put($unpublishedDocumentPath, 'private document');
        $unpublishedProgram = ProgramKerja::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $bidang->id,
            'name' => 'Program Dokumen Privat',
            'description' => 'Program belum diterbitkan.',
            'date' => now()->toDateString(),
            'status' => ProgramStatus::Planned,
            'documentation_path' => $unpublishedDocumentPath,
            'published' => false,
        ]);
        $this->get(route('public.programs.documentation', $unpublishedProgram))->assertNotFound();
    }

    public function test_archived_period_content_is_read_only_but_remains_publicly_available(): void
    {
        $superadmin = $this->createSuperadmin();
        $period = $this->createPeriod('Periode Arsip', PeriodStatus::Archived);
        $bidang = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Bidang Historis',
        ]);
        $member = Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $bidang->id,
            'name' => 'Anggota Historis',
            'position' => 'Ketua',
        ]);
        $program = ProgramKerja::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $bidang->id,
            'name' => 'Program Historis',
            'description' => 'Data historis yang dipublikasikan.',
            'date' => now()->toDateString(),
            'status' => ProgramStatus::Completed,
            'published' => true,
        ]);

        $this->actingAs($superadmin)
            ->get(route('admin.members.edit', $member))
            ->assertForbidden();
        $this->actingAs($superadmin)
            ->put(route('admin.programs.update', $program), [
                'bidang_id' => $bidang->id,
                'name' => 'Nama Diubah',
                'description' => 'Tidak boleh diubah.',
                'date' => now()->toDateString(),
                'status' => ProgramStatus::Completed->value,
                'published' => '1',
            ])
            ->assertForbidden();

        $this->get(route('public.structure', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSee('Anggota Historis');
        $this->get(route('public.programs', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSee('Program Historis');
        $this->assertDatabaseHas('program_kerjas', [
            'id' => $program->id,
            'name' => 'Program Historis',
        ]);
    }

    public function test_deleting_a_period_removes_its_organization_content_and_media(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $superadmin = $this->createSuperadmin();
        $period = $this->createPeriod('Periode Untuk Dihapus', PeriodStatus::Active);
        $bidang = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Bidang Untuk Dihapus',
        ]);
        $member = Member::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $bidang->id,
            'name' => 'Anggota Untuk Dihapus',
            'position' => 'Anggota',
            'photo_path' => 'member-photos/member.jpg',
        ]);
        $program = ProgramKerja::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $bidang->id,
            'name' => 'Program Untuk Dihapus',
            'description' => 'Konten yang ikut dihapus bersama periode.',
            'date' => now()->toDateString(),
            'status' => ProgramStatus::Completed,
            'documentation_path' => 'program-documentation/program.pdf',
            'published' => true,
        ]);
        Storage::disk('public')->put($member->photo_path, 'photo content');
        Storage::disk('local')->put($program->documentation_path, 'document content');

        $this->actingAs($superadmin)
            ->from(route('admin.periods.index'))
            ->delete(route('admin.periods.destroy', $period))
            ->assertRedirect(route('admin.periods.index'))
            ->assertSessionHas('status', 'Periode beserta data organisasi dan media terkait berhasil dihapus.');

        $this->assertDatabaseMissing('periods', ['id' => $period->id]);
        $this->assertDatabaseMissing('bidangs', ['id' => $bidang->id]);
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
        $this->assertDatabaseMissing('program_kerjas', ['id' => $program->id]);
        Storage::disk('public')->assertMissing($member->photo_path);
        Storage::disk('local')->assertMissing($program->documentation_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superadmin->id,
            'activity' => 'period.deleted',
        ]);
    }

    public function test_draft_period_content_is_not_exposed_to_public(): void
    {
        $period = $this->createPeriod('Periode Draft', PeriodStatus::Draft);
        $bidang = Bidang::query()->create([
            'period_id' => $period->id,
            'name' => 'Bidang Persiapan',
        ]);
        ProgramKerja::query()->create([
            'period_id' => $period->id,
            'bidang_id' => $bidang->id,
            'name' => 'Program Belum Aktif',
            'description' => 'Konten periode draft.',
            'date' => now()->toDateString(),
            'status' => ProgramStatus::Planned,
            'published' => true,
        ]);

        $this->get(route('public.structure', ['period_id' => $period->id]))->assertNotFound();
        $this->get(route('public.programs'))
            ->assertOk()
            ->assertDontSee('Program Belum Aktif');
    }

    public function test_profile_settings_can_be_updated_by_superadmin_and_render_publicly(): void
    {
        $superadmin = $this->createSuperadmin();

        $this->actingAs($superadmin)
            ->put(route('admin.website-settings.update'), [
                'organization_name' => 'PC IPM Babadan',
                'about' => 'Profil yang dikelola dari dashboard.',
                'history' => '',
                'vision' => 'Visi organisasi.',
                'mission' => 'Misi organisasi.',
                'contact_email' => 'kontak@example.test',
                'contact_whatsapp' => '',
                'instagram_url' => '',
            ])
            ->assertRedirect(route('admin.website-settings.edit'));

        $this->get(route('public.profile'))
            ->assertOk()
            ->assertSee('Profil yang dikelola dari dashboard.')
            ->assertSee('Visi organisasi.');
    }

    public function test_superadmin_can_grant_website_settings_permission_to_an_operator_individually(): void
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $permission = Permission::query()->where('key', 'website.settings.manage')->firstOrFail();

        app(PermissionManagementService::class)->setOverride(
            $superadmin,
            $operator,
            $permission,
            PermissionEffect::Allow,
        );

        $this->actingAs($operator)->get(route('admin.website-settings.edit'))->assertOk();
    }

    private function createSuperadmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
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
}
