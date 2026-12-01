<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Member extends Model
{
    protected $fillable = [
        'period_id',
        'bidang_id',
        'name',
        'position',
        'photo_path',
        'short_description',
        'instagram_url',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'bidang_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }
}
