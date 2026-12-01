<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\PermissionPreset;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class OperatorAccountService
{
    public function create(
        User $actor,
        array $attributes,
        PermissionPreset $preset,
        PermissionManagementService $permissions,
    ): User {
        $this->authorizeSuperadmin($actor);

        return DB::transaction(function () use ($actor, $attributes, $preset, $permissions): User {
            $operator = new User;
            $operator->forceFill([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'username' => $attributes['username'],
                'password' => $attributes['password'],
                'role' => UserRole::Admin,
                'verification_status' => null,
            ]);
            $operator->save();

            $permissions->assignPreset($actor, $operator, $preset);
            $this->log($actor, 'operator.created', "Akun operator {$operator->id} dibuat.");

            return $operator;
        });
    }

    public function update(User $actor, User $operator, array $attributes): User
    {
        $this->authorizeOperator($actor, $operator);

        return DB::transaction(function () use ($actor, $operator, $attributes): User {
            $operator = User::query()->lockForUpdate()->findOrFail($operator->id);
            $this->authorizeOperator($actor, $operator);

            if (blank($attributes['password'] ?? null)) {
                unset($attributes['password']);
            }

            $operator->fill($attributes);
            $operator->save();
            $this->log($actor, 'operator.updated', "Akun operator {$operator->id} diperbarui.");

            return $operator;
        });
    }

    public function delete(User $actor, User $operator): void
    {
        $this->authorizeOperator($actor, $operator);

        DB::transaction(function () use ($actor, $operator): void {
            $operator = User::query()->lockForUpdate()->findOrFail($operator->id);
            $this->authorizeOperator($actor, $operator);

            $this->log(
                $actor,
                'operator.deleted',
                "Akun operator {$operator->id} ({$operator->email}) dihapus permanen; riwayat aktivitas dipertahankan.",
            );
            $operator->delete();
        });
    }

    private function authorizeOperator(User $actor, User $operator): void
    {
        $this->authorizeSuperadmin($actor);

        if (! $operator->hasRole(UserRole::Admin)) {
            throw new AuthorizationException('Hanya akun admin/operator yang dapat dikelola di halaman ini.');
        }
    }

    private function authorizeSuperadmin(User $actor): void
    {
        if (! $actor->hasRole(UserRole::Superadmin)) {
            throw new AuthorizationException('Hanya superadmin yang dapat mengelola akun operator.');
        }
    }

    private function log(User $actor, string $activity, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'activity' => $activity,
            'description' => $description,
            'ip_address' => request()->ip(),
        ]);
    }
}
