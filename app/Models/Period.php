<?php

namespace App\Models;

use App\Enums\PeriodStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    protected $fillable = [
        'name',
        'start_year',
        'end_year',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'end_year' => 'integer',
            'status' => PeriodStatus::class,
        ];
    }

    public function isArchived(): bool
    {
        return $this->status === PeriodStatus::Archived;
    }

    public function bidangs(): HasMany
    {
        return $this->hasMany(Bidang::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function programKerjas(): HasMany
    {
        return $this->hasMany(ProgramKerja::class);
    }

    public function lpjDocuments(): HasMany
    {
        return $this->hasMany(LpjDocument::class);
    }

    public function musycabs(): HasMany
    {
        return $this->hasMany(Musycab::class);
    }
}
