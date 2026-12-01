<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\User;
use Database\Seeders\PermissionPresetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OperatorManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_create_and_manage_operator_accounts_and_permissions(): void
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $verificationPreset = PermissionPreset::query()->where('slug', 'operator-verifikasi')->firstOrFail();
        $organizationPreset = PermissionPreset::query()->where('slug', 'operator-organisasi')->firstOrFail();

        $this->actingAs($superadmin)
            ->get(route('admin.operators.create'))
            ->assertOk()
            ->assertSee($verificationPreset->name);

        $this->actingAs($superadmin)
            ->post(route('admin.operators.store'), [
                'name' => 'Operator Verifikasi',
                'email' => 'operator.verifikasi@example.test',
                'username' => 'operator-verifikasi',
                'password' => 'Operator-password-123!',
                'password_confirmation' => 'Operator-password-123!',
                'permission_preset_id' => $verificationPreset->id,
            ])
            ->assertRedirect();

        $operator = User::query()->where('email', 'operator.verifikasi@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $operator->role);
        $this->assertNull($operator->verification_status);
        $this->assertTrue(Hash::check('Operator-password-123!', $operator->password));
        $this->assertTrue($operator->hasPermission('participants.verify'));
        $this->assertFalse($operator->hasPermission('votes.view_details'));

        $this->actingAs($superadmin)
            ->get(route('admin.operators.index'))
            ->assertOk()
            ->assertSee($operator->email)
            ->assertSee($verificationPreset->name);
        $this->actingAs($superadmin)
            ->get(route('admin.operators.edit', $operator))
            ->assertOk()
            ->assertDontSee('votes.view_details');

        $this->actingAs($superadmin)
            ->put(route('admin.operators.update', $operator), [
                'name' => 'Operator Verifikasi Cabang',
                'email' => $operator->email,
                'username' => $operator->username,
                'password' => 'Operator-password-456!',
                'password_confirmation' => 'Operator-password-456!',
            ])
            ->assertRedirect(route('admin.operators.edit', $operator));
        $operator->refresh();
        $this->assertSame('Operator Verifikasi Cabang', $operator->name);
        $this->assertTrue(Hash::check('Operator-password-456!', $operator->password));

        $this->actingAs($superadmin)
            ->post(route('admin.operators.presets.store', [$operator, $organizationPreset]))
            ->assertRedirect();
        $this->assertTrue($operator->fresh()->hasPermission('programs.manage'));

        $verifyPermission = Permission::query()->where('key', 'participants.verify')->firstOrFail();
        $this->actingAs($superadmin)
            ->put(route('admin.operators.permissions.update', [$operator, $verifyPermission]), [
                'effect' => 'deny',
            ])
            ->assertRedirect();
        $this->assertFalse($operator->fresh()->hasPermission('participants.verify'));

        $this->actingAs($superadmin)
            ->delete(route('admin.operators.permissions.destroy', [$operator, $verifyPermission]))
            ->assertRedirect();
        $this->assertTrue($operator->fresh()->hasPermission('participants.verify'));

        $this->actingAs($superadmin)
            ->delete(route('admin.operators.presets.destroy', [$operator, $verificationPreset]))
            ->assertRedirect();
        $this->assertFalse($operator->fresh()->hasPermission('participants.verify'));
        $this->assertTrue($operator->fresh()->hasPermission('programs.manage'));
    }

    public function test_only_superadmin_can_access_operator_management(): void
    {
        $this->seed(PermissionPresetSeeder::class);
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $participant = User::factory()->create([
            'role' => UserRole::Participant,
        ]);

        $this->actingAs($operator)->get(route('admin.operators.index'))->assertForbidden();
        $this->actingAs($operator)->post(route('admin.operators.store'), [])->assertForbidden();
        $this->actingAs($operator)->delete(route('admin.operators.destroy', $operator))->assertForbidden();
        $this->actingAs($participant)->get(route('admin.operators.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('admin.operators.edit', $participant))->assertForbidden();

        $superadmin = $this->createSuperadmin();
        $this->actingAs($superadmin)->get(route('admin.operators.edit', $participant))->assertNotFound();
        $this->actingAs($superadmin)->delete(route('admin.operators.destroy', $participant))->assertNotFound();
        $this->actingAs($superadmin)->delete(route('admin.operators.destroy', $superadmin))->assertNotFound();
    }

    public function test_superadmin_cannot_assign_votes_view_details_through_an_override_or_preset(): void
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $preset = PermissionPreset::query()->where('slug', 'operator-verifikasi')->firstOrFail();
        $this->actingAs($superadmin)->post(route('admin.operators.store'), [
            'name' => 'Operator Uji',
            'email' => 'operator.uji@example.test',
            'username' => 'operator-uji',
            'password' => 'Operator-password-123!',
            'password_confirmation' => 'Operator-password-123!',
            'permission_preset_id' => $preset->id,
        ])->assertRedirect();

        $operator = User::query()->where('email', 'operator.uji@example.test')->firstOrFail();
        $voteDetails = Permission::query()->where('key', 'votes.view_details')->firstOrFail();
        $voteDetails->forceFill(['superadmin_only' => false])->save();
        $protectedPreset = PermissionPreset::query()->create([
            'slug' => 'preset-uji-terlarang',
            'name' => 'Preset uji',
            'description' => 'Preset yang mencoba memberi izin superadmin.',
        ]);
        $protectedPreset->permissions()->attach($voteDetails);

        $this->actingAs($superadmin)
            ->put(route('admin.operators.permissions.update', [$operator, $voteDetails]), [
                'effect' => 'allow',
            ])
            ->assertForbidden();
        $this->actingAs($superadmin)
            ->post(route('admin.operators.presets.store', [$operator, $protectedPreset]))
            ->assertForbidden();

        $this->assertFalse($operator->fresh()->hasPermission('votes.view_details'));
    }

    public function test_superadmin_can_delete_an_operator_while_preserving_ownerless_activity_history(): void
    {
        $this->seed(PermissionPresetSeeder::class);
        $superadmin = $this->createSuperadmin();
        $operator = User::factory()->create([
            'role' => UserRole::Admin,
            'verification_status' => null,
        ]);
        $preset = PermissionPreset::query()->where('slug', 'operator-verifikasi')->firstOrFail();
        $operator->permissionPresets()->attach($preset, ['assigned_by' => $superadmin->id]);
        $permission = Permission::query()->where('key', 'participants.verify')->firstOrFail();
        $operator->permissionOverrides()->create([
            'permission_id' => $permission->id,
            'effect' => 'deny',
            'assigned_by' => $superadmin->id,
        ]);
        $history = ActivityLog::query()->create([
            'user_id' => $operator->id,
            'activity' => 'operator.test_activity',
            'description' => 'Riwayat operator untuk pengujian.',
        ]);

        $this->actingAs($superadmin)
            ->delete(route('admin.operators.destroy', $operator))
            ->assertRedirect(route('admin.operators.index'));

        $this->assertDatabaseMissing('users', ['id' => $operator->id]);
        $this->assertDatabaseMissing('user_permission_presets', ['user_id' => $operator->id]);
        $this->assertDatabaseMissing('user_permission_overrides', ['user_id' => $operator->id]);
        $this->assertDatabaseHas('activity_logs', [
            'id' => $history->id,
            'user_id' => null,
            'activity' => 'operator.test_activity',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superadmin->id,
            'activity' => 'operator.deleted',
            'description' => "Akun operator {$operator->id} ({$operator->email}) dihapus permanen; riwayat aktivitas dipertahankan.",
        ]);
    }

    private function createSuperadmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Superadmin,
            'verification_status' => null,
        ]);
    }
}
