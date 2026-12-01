<?php

namespace App\Enums;

enum MusycabStatus: string
{
    case Planned = 'planned';
    case Ongoing = 'ongoing';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::Ongoing => 'Berlangsung',
            self::Completed => 'Selesai',
        };
    }
}
