<?php

namespace App\Models;

use App\Enums\MusycabStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Musycab extends Model
{
    protected $fillable = [
        'period_id',
        'name',
        'description',
        'venue',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => MusycabStatus::class,
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function elections(): HasMany
    {
        return $this->hasMany(Election::class);
    }
}
