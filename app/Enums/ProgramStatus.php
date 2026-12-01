<?php

namespace App\Enums;

enum ProgramStatus: string
{
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case NotImplemented = 'not_implemented';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::InProgress => 'Sedang berjalan',
            self::Completed => 'Selesai',
            self::NotImplemented => 'Tidak terlaksana',
        };
    }
}
