<?php

namespace App\Enums;

enum PeriodStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';
}
