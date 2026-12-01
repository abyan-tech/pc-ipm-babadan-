<?php

namespace App\Enums;

enum ElectionStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Open => 'Berlangsung',
            self::Closed => 'Ditutup',
        };
    }
}
