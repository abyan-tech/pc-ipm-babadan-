<?php

namespace Tests\Feature;

use App\Enums\PeriodStatus;
use App\Enums\PermissionEffect;
use App\Enums\UserRole;
use App\Models\Period;
use App\Models\Permission;
use App\Models\User;
use App\Services\PermissionManagementService;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_routes_require_the_manage_periods_permission(): void
    {
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $superadmin = $this->createSuperadmin();

        $this->actingAs($operator)->get('/admin/periods')->assertForbidden();
        $this->actingAs($superadmin)->get('/admin/periods')->assertOk();
        $this->actingAs($superadmin)->get('/admin/periods/create')->assertOk();
    }

    public function test_superadmin_can_grant_period_management_to_an_operator_individually(): void
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $permission = Permission::query()->where('key', 'periods.manage')->firstOrFail();

        app(PermissionManagementService::class)->setOverride(
            $superadmin,
            $operator,
            $permission,
            PermissionEffect::Allow,
        );

        $this->assertDatabaseHas('user_permission_overrides', [
            'user_id' => $operator->id,
            'permission_id' => $permission->id,
            'effect' => PermissionEffect::Allow->value,
        ]);
        $this->assertTrue($operator->fresh()->hasPermission('periods.manage'));

        $this->actingAs($operator)->get('/admin/periods')->assertOk();
    }

    public function test_superadmin_can_create_and_delete_a_period(): void
    {
        $superadmin = $this->createSuperadmin();

        $this->actingAs($superadmin)
            ->post('/admin/periods', [
                'name' => 'Periode Uji',
                'start_year' => 2026,
                'end_year' => 2028,
                'description' => 'Data periode untuk pengujian.',
            ])
            ->assertRedirect(route('admin.periods.index'));

        $period = Period::query()->where('name', 'Periode Uji')->firstOrFail();
        $this->assertSame(PeriodStatus::Draft, $period->status);

        $this->actingAs($superadmin)
            ->get(route('admin.periods.edit', $period))
            ->assertOk()
            ->assertSee('Periode Uji');
        $this->actingAs($superadmin)
            ->get(route('admin.periods.index'))
            ->assertOk()
            ->assertSee('Periode Uji');

        $this->actingAs($superadmin)
            ->delete(route('admin.periods.destroy', $period))
            ->assertRedirect(route('admin.periods.index'));

        $this->assertDatabaseMissing('periods', ['id' => $period->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superadmin->id,
            'activity' => 'period.deleted',
        ]);
    }

    public function test_activating_a_new_period_archives_the_previous_one_without_changing_its_data(): void
    {
        $superadmin = $this->createSuperadmin();
        $first = $this->createDraftPeriod('Periode Pertama', 'Catatan historis tetap.');
        $second = $this->createDraftPeriod('Periode Kedua', 'Periode baru.');

        $this->actingAs($superadmin)
            ->post(route('admin.periods.activate', $first))
            ->assertRedirect(route('admin.periods.index'));

        $historicalData = $first->fresh()->only(['name', 'start_year', 'end_year', 'description']);

        $this->actingAs($superadmin)
            ->post(route('admin.periods.activate', $second))
            ->assertRedirect(route('admin.periods.index'));

        $first->refresh();
        $second->refresh();

        $this->assertSame(PeriodStatus::Archived, $first->status);
        $this->assertSame($historicalData, $first->only(['name', 'start_year', 'end_year', 'description']));
        $this->assertSame(PeriodStatus::Active, $second->status);
        $this->assertSame(1, Period::query()->where('status', PeriodStatus::Active->value)->count());
        $this->actingAs($superadmin)
            ->get(route('admin.periods.index'))
            ->assertOk()
            ->assertSee('Periode Pertama')
            ->assertSee('Periode Kedua');
    }

    public function test_archived_period_can_be_reactivated_and_archives_the_current_active_period(): void
    {
        $superadmin = $this->createSuperadmin();
        $period = $this->createDraftPeriod('Periode Arsip', 'Data tetap tersimpan.');

        $this->actingAs($superadmin)
            ->post(route('admin.periods.activate', $period))
            ->assertRedirect(route('admin.periods.index'));
        $this->actingAs($superadmin)
            ->post(route('admin.periods.archive', $period))
            ->assertRedirect(route('admin.periods.index'));

        $this->actingAs($superadmin)->get(route('admin.periods.edit', $period))->assertForbidden();
        $this->actingAs($superadmin)->put(route('admin.periods.update', $period), [
            'name' => 'Nama diubah',
            'start_year' => 2026,
            'end_year' => 2028,
        ])->assertForbidden();

        $current = $this->createDraftPeriod('Periode Pengganti', 'Aktif sebelum arsip dibuka kembali.');
        $this->actingAs($superadmin)
            ->post(route('admin.periods.activate', $current))
            ->assertRedirect(route('admin.periods.index'));
        $this->assertSame(PeriodStatus::Archived, $period->fresh()->status);

        $this->actingAs($superadmin)
            ->post(route('admin.periods.activate', $period))
            ->assertRedirect(route('admin.periods.index'))
            ->assertSessionHas('status', 'Periode arsip dibuka kembali. Periode aktif sebelumnya otomatis diarsipkan.');

        $this->assertSame(PeriodStatus::Active, $period->fresh()->status);
        $this->assertSame(PeriodStatus::Archived, $current->fresh()->status);
        $this->assertSame(1, Period::query()->where('status', PeriodStatus::Active->value)->count());
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superadmin->id,
            'activity' => 'period.reactivated',
        ]);
    }

    public function test_end_year_must_not_precede_start_year(): void
    {
        $superadmin = $this->createSuperadmin();

        $this->actingAs($superadmin)
            ->from('/admin/periods/create')
            ->post('/admin/periods', [
                'name' => 'Periode Tidak Valid',
                'start_year' => 2028,
                'end_year' => 2026,
            ])
            ->assertSessionHasErrors('end_year');

        $this->assertDatabaseMissing('periods', ['name' => 'Periode Tidak Valid']);
    }

    private function createSuperadmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);
    }

    private function createDraftPeriod(string $name, string $description): Period
    {
        $period = new Period;
        $period->forceFill([
            'name' => $name,
            'start_year' => 2026,
            'end_year' => 2028,
            'description' => $description,
            'status' => PeriodStatus::Draft,
        ]);
        $period->save();

        return $period;
    }
}
