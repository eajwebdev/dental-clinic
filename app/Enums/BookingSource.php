<?php

namespace App\Enums;

enum BookingSource: string
{
    case Online = 'online';
    case Messenger = 'messenger';
    case WalkIn = 'walk_in';
    case Phone = 'phone';

    public function label(): string
    {
        return $this === self::WalkIn ? 'Walk-in' : ucfirst($this->value);
    }
}
