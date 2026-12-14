<?php

namespace App\Enums;

enum BookingFailure: string
{
    case OnlineDisabled = 'online_disabled';
    case Closed = 'closed';
    case DayFull = 'day_full';
    case SlotFull = 'slot_full';
    case SlotUnavailable = 'slot_unavailable';
    case TooSoon = 'too_soon';
    case OutOfWindow = 'out_of_window';
    case DoctorUnavailable = 'doctor_unavailable';

    case NotActive = 'not_active';
    case TooLateToCancel = 'too_late_to_cancel';
    case NotYet = 'not_yet';

    public function message(): string
    {
        return match ($this) {
            self::OnlineDisabled => 'Online booking is off right now. Please message the clinic on Messenger.',
            self::Closed => 'The clinic is closed on that date. Please choose another day.',
            self::DayFull => 'That day is now fully booked. Please choose another day.',
            self::SlotFull => 'That time was just taken. Please choose another time.',
            self::SlotUnavailable => 'That time is not on the clinic\'s schedule. Please choose another time.',
            self::TooSoon => 'That time is too soon to book. Please choose a later time.',
            self::OutOfWindow => 'That date is not open for booking yet.',
            self::NotActive => 'This appointment can no longer be changed.',
            self::NotYet => 'You can mark this only on or after the day of the visit.',
            self::TooLateToCancel => 'It is too late to cancel online. Please call the clinic.',
            self::DoctorUnavailable => 'That doctor is not in on that date. Please choose another doctor or day.',
        };
    }

    /** Staff may book past these after a warning. */
    public function canBeForced(): bool
    {
        return $this === self::DayFull || $this === self::SlotFull;
    }
}
