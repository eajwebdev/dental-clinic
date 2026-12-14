<?php

namespace App\Enums;

enum DayStatus: string
{
    case Available = 'available';
    case Limited = 'limited';
    case Full = 'full';
    case Closed = 'closed';
    case Past = 'past';
    case OutOfWindow = 'out_of_window';

    public function isBookable(): bool
    {
        return $this === self::Available || $this === self::Limited;
    }
}
