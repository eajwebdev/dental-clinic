<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    /**
     * Only a cancelled booking gives its spot back. Completed and no-show bookings keep
     * theirs, so finishing the morning's patients never reopens the afternoon.
     *
     * @return list<self>
     */
    public static function occupying(): array
    {
        return [self::Pending, self::Confirmed, self::Completed, self::NoShow];
    }

    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }

    public function label(): string
    {
        return $this === self::NoShow ? 'No-show' : ucfirst($this->value);
    }
}
