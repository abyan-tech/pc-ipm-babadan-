<?php

namespace Tests\Feature;

use App\Enums\PermissionEffect;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\User;
use App\Services\PermissionManagementService;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_available_and_admin_routes_remain_protected(): void
    {
        $this->get('/register')->assertOk();
        $this->get('/admin/participants')->assertRedirect(route('login'));
    }

    public function test_role_middleware_separates_admin_and_participant_dashboards(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);

        $participant = User::factory()->create([
            'role' => UserRole::Participant,
            'verification_status' => VerificationStatus::Pending,
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($participant)->get('/admin')->assertForbidden();
        $this->actingAs($participant)->get('/peserta')->assertRedirect(route('participant.status'));
        $this->actingAs($participant)->get(route('participant.status'))->assertOk();
    }

    public function test_only_approved_participants_can_open_participant_dashboard(): void
    {
        $participant = User::factory()->create([
            'role' => UserRole::Participant,
            'verification_status' => VerificationStatus::Approved,
        ]);

        $this->actingAs($participant)->get('/peserta')->assertOk();
    }

    public function test_operator_presets_and_overrides_never_grant_individual_vote_details(): void
    {
        $this->seed(PermissionPresetSeeder::class);

        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);

        $musycabPreset = PermissionPreset::query()
            ->where('slug', 'operator-musycab')
            ->firstOrFail();
        $superadmin = User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);

        app(PermissionManagementService::class)->assignPreset($superadmin, $operator, $musycabPreset);

        $this->assertTrue($operator->hasPermission('elections.manage'));
        $this->assertFalse($operator->hasPermission('votes.view_details'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superadmin->id,
            'activity' => 'permission.preset_assigned',
        ]);

        $protectedPermission = Permission::query()
            ->where('key', 'votes.view_details')
            ->firstOrFail();
        $protectedPermission->forceFill(['superadmin_only' => false])->save();

        $operator->permissionOverrides()->create([
            'permission_id' => $protectedPermission->id,
            'effect' => PermissionEffect::Allow,
        ]);

        $this->assertFalse($operator->hasPermission('votes.view_details'));
    }

    public function test_superadmin_cannot_assign_vote_detail_permission_to_an_operator(): void
    {
        $this->seed(PermissionPresetSeeder::class);

        $superadmin = User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $permission = Permission::query()->where('key', 'votes.view_details')->firstOrFail();

        $this->expectException(AuthorizationException::class);

        app(PermissionManagementService::class)->setOverride(
            $superadmin,
            $operator,
            $permission,
            PermissionEffect::Allow,
        );
    }

    public function test_superadmin_has_system_access_including_vote_detail_permission(): void
    {
        $superadmin = User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);

        $this->assertTrue($superadmin->hasPermission('votes.view_details'));
    }
}
