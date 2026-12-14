<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\OverrideType;
use App\Models\Booking;
use App\Models\ScheduleOverride;
use App\Models\WeeklyHour;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Changes opening hours. Existing bookings are never cancelled; staff see the affected ones first. */
class ScheduleEditor
{
    public function __construct(private readonly AvailabilityService $availability, private readonly DateLock $lock) {}

    /**
     * @param  list<string>  $dates
     * @param  array{type: string, start?: ?string, end?: ?string, max_bookings?: ?int, note?: ?string}  $values
     * @param  list<int>  $doctorIds
     */
    public function saveDates(array $dates, array $values, array $doctorIds, bool $confirmed): void
    {
        $custom = $values['type'] === OverrideType::CustomHours->value;

        $this->change($dates, $confirmed, function () use ($dates, $values, $doctorIds, $custom) {
            foreach ($dates as $date) {
                $override = ScheduleOverride::updateOrCreate(['date' => $date], [
                    'type' => $values['type'],
                    'start' => $custom ? $values['start'] ?? null : null,
                    'end' => $custom ? $values['end'] ?? null : null,
                    'max_bookings' => $values['max_bookings'] ?? null,
                    'note' => $values['note'] ?? null,
                ]);
                $override->doctors()->sync($doctorIds);
            }
        });
    }

    /** @param list<string> $dates */
    public function resetDates(array $dates, bool $confirmed): void
    {
        $this->change($dates, $confirmed, fn () => ScheduleOverride::whereIn('date', $dates)->get()->each->delete());
    }

    /** @param list<array<string, mixed>> $hours */
    public function saveWeek(array $hours, bool $confirmed): void
    {
        $dates = $this->upcoming()->distinct()->toBase()->pluck('date')->map(fn ($date) => substr((string) $date, 0, 10))->all();

        $this->change($dates, $confirmed, function () use ($hours) {
            foreach ($hours as $hour) {
                WeeklyHour::updateOrCreate(['weekday' => $hour['weekday']], $hour);
            }
        });
    }

    /** @param list<string> $dates */
    private function change(array $dates, bool $confirmed, Closure $save): void
    {
        $this->lock->run($dates, function () use ($dates, $confirmed, $save) {
            $save();
            AvailabilityCache::flush();

            if (! $confirmed && $conflicts = $this->conflicts($dates)) {
                // Throwing rolls the change back, so nothing is saved until staff confirm.
                // One message, because Inertia passes on only the first message of each field.
                throw ValidationException::withMessages(['conflicts' => implode("\n", $conflicts)]);
            }
        });
    }

    /**
     * @param  list<string>  $dates
     * @return list<string>
     */
    private function conflicts(array $dates): array
    {
        $conflicts = [];

        foreach ($this->upcoming()->whereIn('date', $dates)->orderBy('date')->orderBy('start_time')->get()->groupBy(fn (Booking $b) => $b->date->toDateString()) as $date => $bookings) {
            $day = $this->availability->day($date);

            foreach ($bookings as $booking) {
                $fits = $day->slot($booking->start_time) !== null
                    && ($booking->doctor_id === null || $day->doctors->contains('id', $booking->doctor_id));

                if (! $fits) {
                    $conflicts[] = "{$booking->whenLabel()}, {$booking->patient_name}, {$booking->patient_phone}";
                }
            }
        }

        return $conflicts;
    }

    /** @return Builder<Booking> */
    private function upcoming(): Builder
    {
        return Booking::query()->where('date', '>=', today()->toDateString())
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed]);
    }
}
