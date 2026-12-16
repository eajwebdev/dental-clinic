<?php

namespace App\Enums;

enum AttendanceType: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return $this === self::In ? 'Clock in' : 'Clock out';
    }
}
