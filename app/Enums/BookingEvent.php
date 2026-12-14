<?php

namespace App\Enums;

enum BookingEvent: string
{
    case Received = 'received';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case Reminder = 'reminder';

    public function subject(): string
    {
        return match ($this) {
            self::Received => 'We received your booking request',
            self::Confirmed => 'Your appointment is confirmed',
            self::Rescheduled => 'Your appointment has moved',
            self::Cancelled => 'Your appointment is cancelled',
            self::Reminder => 'Reminder: your appointment is tomorrow',
        };
    }

    public function intro(): string
    {
        return match ($this) {
            self::Received => 'Thank you for booking with us. The clinic will confirm your appointment soon.',
            self::Confirmed => 'We look forward to seeing you. Please arrive 10 minutes early.',
            self::Rescheduled => 'Here is your new schedule. Please arrive 10 minutes early.',
            self::Cancelled => 'This appointment will not go ahead. You can book a new time on our website whenever you are ready.',
            self::Reminder => 'We look forward to seeing you tomorrow. Please arrive 10 minutes early.',
        };
    }
}
