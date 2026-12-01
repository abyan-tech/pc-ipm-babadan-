<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ElectionTieResolution extends Model
{
    protected $fillable = [
        'election_id',
        'resolved_by',
        'reason',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function selectedCandidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'election_tie_resolution_candidates')
            ->withTimestamps();
    }
}
