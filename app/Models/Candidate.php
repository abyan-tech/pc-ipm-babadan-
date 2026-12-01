<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Candidate extends Model
{
    protected $fillable = [
        'musycab_id',
        'name',
        'origin_name',
        'biography',
        'candidate_number',
    ];

    protected function casts(): array
    {
        return [
            'musycab_id' => 'integer',
            'candidate_number' => 'integer',
        ];
    }

    public function musycab(): BelongsTo
    {
        return $this->belongsTo(Musycab::class);
    }

    public function elections(): BelongsToMany
    {
        return $this->belongsToMany(Election::class, 'election_candidates')->withTimestamps();
    }
}
