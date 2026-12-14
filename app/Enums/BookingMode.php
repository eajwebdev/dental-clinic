<?php

namespace App\Enums;

enum BookingMode: string
{
    case Online = 'online';
    case Messenger = 'messenger';
    case Both = 'both';

    public function allowsOnline(): bool
    {
        return $this !== self::Messenger;
    }

    public function allowsMessenger(): bool
    {
        return $this !== self::Online;
    }
}
