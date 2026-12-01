<?php

namespace App\Models;

use App\Enums\ProgramStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramKerja extends Model
{
    protected $table = 'program_kerjas';

    protected $fillable = [
        'period_id',
        'bidang_id',
        'name',
        'description',
        'goals',
        'date',
        'status',
        'documentation_path',
        'published',
    ];

    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'bidang_id' => 'integer',
            'date' => 'date',
            'status' => ProgramStatus::class,
            'published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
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
