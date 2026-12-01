<?php

namespace App\Models;

use App\Enums\PermissionEffect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPermissionOverride extends Model
{
    protected $fillable = [
        'permission_id',
        'effect',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'effect' => PermissionEffect::class,
        ];
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
