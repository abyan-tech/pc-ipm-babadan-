<?php

namespace App\Models;

use App\Enums\ElectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Election extends Model
{
    protected $fillable = [
        'musycab_id',
        'name',
        'max_selections',
        'winner_count',
        'status',
        'created_by',
        'opened_at',
        'closed_at',
        'closed_by',
        'results_published_at',
        'published_by',
    ];

    protected function casts(): array
    {
        return [
            'musycab_id' => 'integer',
            'max_selections' => 'integer',
            'winner_count' => 'integer',
            'status' => ElectionStatus::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'results_published_at' => 'datetime',
        ];
    }

    public function musycab(): BelongsTo
    {
        return $this->belongsTo(Musycab::class);
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'election_candidates')
            ->withPivot('id')
            ->withTimestamps();
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(ElectionBallot::class);
    }

    public function tieResolution(): HasOne
    {
        return $this->hasOne(ElectionTieResolution::class);
    }
}
