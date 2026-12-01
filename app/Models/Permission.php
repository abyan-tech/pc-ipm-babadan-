<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $fillable = [
        'key',
        'description',
        'superadmin_only',
    ];

    protected function casts(): array
    {
        return [
            'superadmin_only' => 'boolean',
        ];
    }

    public function presets(): BelongsToMany
    {
        return $this->belongsToMany(PermissionPreset::class, 'permission_preset_permissions')
            ->withTimestamps();
    }
}
