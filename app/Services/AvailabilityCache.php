<?php

namespace App\Services;

use App\Data\DayAvailability;
use App\Data\TimeSlot;
use App\Models\Doctor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** The public calendar data. Display only: BookingService always checks live data. */
class AvailabilityCache
{
    private const SECONDS = 60;

    private const VERSION = 'availability.version';

    public function __construct(private readonly AvailabilityService $availability) {}

    /** @return list<array<string, mixed>> */
    public function month(string $month): array
    {
        $version = Cache::get(self::VERSION, 0);

        return Cache::remember("availability.{$version}.{$month}", self::SECONDS, fn () => array_values(
            array_map($this->present(...), $this->availability->month($month)),
        ));
    }

    /** Waits for the commit, so nobody can re-cache the old numbers in between. */
    public static function flush(): void
    {
        DB::afterCommit(fn () => Cache::forever(self::VERSION, bin2hex(random_bytes(8))));
    }

    /** @return array<string, mixed> */
    public function present(DayAvailability $day): array
    {
        return [
            'date' => $day->date->toDateString(),
            'status' => $day->status->value,
            'type' => $day->type->value,
            'remaining' => $day->remaining,
            'note' => $day->note,
            'opens' => $day->opensAt,
            'closes' => $day->closesAt,
            'doctors' => $day->doctors->map(fn (Doctor $d) => ['id' => $d->id, 'name' => $d->short_name])->all(),
            'slots' => array_map(fn (TimeSlot $slot) => [
                'time' => $slot->start,
                'end' => $slot->end,
                'remaining' => $slot->remaining,
                'bookable' => $slot->bookable && $day->status->isBookable(),
            ], $day->slots),
        ];
    }
}
