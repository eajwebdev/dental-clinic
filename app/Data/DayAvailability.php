<?php

namespace App\Data;

use App\Enums\DayStatus;
use App\Enums\OverrideType;
use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class DayAvailability
{
    /**
     * @param  list<TimeSlot>  $slots
     * @param  Collection<int, Doctor>  $doctors
     */
    public function __construct(
        public CarbonImmutable $date,
        public DayStatus $status,
        public int $capacity,
        public int $booked,
        public int $remaining,
        public array $slots,
        public Collection $doctors,
        public OverrideType $type,
        public ?string $note,
        public ?string $opensAt,
        public ?string $closesAt,
    ) {}

    public function isOpen(): bool
    {
        return $this->opensAt !== null;
    }

    public function slot(string $start): ?TimeSlot
    {
        return array_find($this->slots, fn (TimeSlot $slot) => $slot->start === $start);
    }
}
