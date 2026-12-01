<?php

namespace App\Models;

use App\Enums\PermissionEffect;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'whatsapp',
        'identity_number',
        'origin_name',
        'profile_photo_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'whatsapp',
        'identity_number',
        'origin_name',
        'profile_photo_path',
        'rejection_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function hasPermission(string $key): bool
    {
        if ($this->hasRole(UserRole::Superadmin)) {
            return true;
        }

        if (! $this->hasRole(UserRole::Admin)) {
            return false;
        }

        $permission = Permission::query()->where('key', $key)->first();

        if (
            ! $permission
            || $permission->superadmin_only
            || $key === 'votes.view_details'
        ) {
            return false;
        }

        $override = $this->permissionOverrides()
            ->where('permission_id', $permission->id)
            ->first()?->effect;

        if ($override !== null) {
            return $override === PermissionEffect::Allow;
        }

        return $this->permissionPresets()
            ->whereHas('permissions', fn ($query) => $query->whereKey($permission->id))
            ->exists();
    }

    public function permissionPresets(): BelongsToMany
    {
        return $this->belongsToMany(PermissionPreset::class, 'user_permission_presets')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function permissionOverrides(): HasMany
    {
        return $this->hasMany(UserPermissionOverride::class);
    }

    public function verificationHistories(): HasMany
    {
        return $this->hasMany(ParticipantVerificationHistory::class)
            ->latest('created_at');
    }
}
