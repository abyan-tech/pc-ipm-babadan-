<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjReview extends Model
{
    protected $fillable = [
        'lpj_document_id',
        'reviewer_id',
        'note',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(LpjDocument::class, 'lpj_document_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
