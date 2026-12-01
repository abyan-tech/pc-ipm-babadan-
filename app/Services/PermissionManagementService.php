<?php

namespace App\Services;

use App\Enums\PermissionEffect;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class PermissionManagementService
{
    public function assignPreset(User $actor, User $target, PermissionPreset $preset): void
    {
        $this->authorizeTarget($actor, $target);

        if ($this->presetContainsSuperadminPermission($preset)) {
            throw new AuthorizationException('Preset memuat izin khusus superadmin.');
        }

        DB::transaction(function () use ($actor, $target, $preset): void {
            $target->permissionPresets()->syncWithoutDetaching([
                $preset->id => ['assigned_by' => $actor->id],
            ]);

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'activity' => 'permission.preset_assigned',
                'description' => "Preset {$preset->slug} diberikan kepada akun {$target->id}.",
                'ip_address' => request()->ip(),
            ]);
        });
    }

    public function removePreset(User $actor, User $target, PermissionPreset $preset): void
    {
        $this->authorizeTarget($actor, $target);

        DB::transaction(function () use ($actor, $target, $preset): void {
            $target->permissionPresets()->detach($preset);

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'activity' => 'permission.preset_removed',
                'description' => "Preset {$preset->slug} dicabut dari akun {$target->id}.",
                'ip_address' => request()->ip(),
            ]);
        });
    }

    public function setOverride(
        User $actor,
        User $target,
        Permission $permission,
        PermissionEffect $effect,
    ): void {
        $this->authorizeTarget($actor, $target);

        if ($this->isSuperadminOnly($permission)) {
            throw new AuthorizationException('Izin ini hanya dapat dimiliki superadmin.');
        }

        DB::transaction(function () use ($actor, $target, $permission, $effect): void {
            $target->permissionOverrides()->updateOrCreate(
                ['permission_id' => $permission->id],
                [
                    'effect' => $effect,
                    'assigned_by' => $actor->id,
                ],
            );

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'activity' => 'permission.override_changed',
                'description' => "Izin {$permission->key} disetel menjadi {$effect->value} untuk akun {$target->id}.",
                'ip_address' => request()->ip(),
            ]);
        });
    }

    public function removeOverride(User $actor, User $target, Permission $permission): void
    {
        $this->authorizeTarget($actor, $target);

        if ($this->isSuperadminOnly($permission)) {
            throw new AuthorizationException('Izin khusus superadmin tidak dapat diatur untuk admin/operator.');
        }

        DB::transaction(function () use ($actor, $target, $permission): void {
            $target->permissionOverrides()
                ->where('permission_id', $permission->id)
                ->delete();

            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'activity' => 'permission.override_removed',
                'description' => "Override izin {$permission->key} dicabut dari akun {$target->id}.",
                'ip_address' => request()->ip(),
            ]);
        });
    }

    private function authorizeTarget(User $actor, User $target): void
    {
        if (! $actor->hasRole(UserRole::Superadmin) || ! $target->hasRole(UserRole::Admin)) {
            throw new AuthorizationException('Hanya superadmin yang dapat mengelola izin akun admin/operator.');
        }
    }

    private function presetContainsSuperadminPermission(PermissionPreset $preset): bool
    {
        return $preset->permissions()
            ->where(function ($query): void {
                $query->where('superadmin_only', true)
                    ->orWhere('key', 'votes.view_details');
            })
            ->exists();
    }

    private function isSuperadminOnly(Permission $permission): bool
    {
        return $permission->superadmin_only || $permission->key === 'votes.view_details';
    }
}
