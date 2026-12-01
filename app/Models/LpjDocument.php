<?php

namespace App\Models;

use App\Enums\LpjDocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LpjDocument extends Model
{
    protected $fillable = [
        'period_id',
        'title',
        'description',
        'file_path',
        'original_file_name',
        'status',
        'uploaded_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'status' => LpjDocumentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(LpjReview::class)->latest();
    }
}
