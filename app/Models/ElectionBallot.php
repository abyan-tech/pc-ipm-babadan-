<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionBallot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'election_id',
        'participant_id',
        'cast_at',
    ];

    protected function casts(): array
    {
        return ['cast_at' => 'datetime'];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_id');
    }

    public function choices(): HasMany
    {
        return $this->hasMany(ElectionBallotChoice::class);
    }
}
