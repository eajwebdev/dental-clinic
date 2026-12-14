<?php

namespace App\Enums;

enum OverrideType: string
{
    case Regular = 'regular';
    case Closed = 'closed';
    case CustomHours = 'custom_hours';
    case MorningOnly = 'morning_only';
    case AfternoonOnly = 'afternoon_only';
}
