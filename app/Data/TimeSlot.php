<?php

namespace App\Data;

final readonly class TimeSlot
{
    public function __construct(
        public string $start,
        public string $end,
        /** Open spots, never more than the day has left. */
        public int $remaining,
        /** False when the slot has started or is inside the lead time. */
        public bool $inTime,
        public bool $bookable,
        /** True when the slot's own limit is reached, ignoring the daily max. */
        public bool $slotFull,
    ) {}
}
