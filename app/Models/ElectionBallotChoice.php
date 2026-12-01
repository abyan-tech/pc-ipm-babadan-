<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionBallotChoice extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'election_ballot_id',
        'election_candidate_id',
    ];

    public function ballot(): BelongsTo
    {
        return $this->belongsTo(ElectionBallot::class, 'election_ballot_id');
    }

    public function electionCandidate(): BelongsTo
    {
        return $this->belongsTo(ElectionCandidate::class);
    }
}
