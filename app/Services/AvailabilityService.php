<?php

namespace App\Services;

use App\Data\DayAvailability;
use App\Data\TimeSlot;
use App\Enums\DayStatus;
use App\Enums\OverrideType;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Models\WeeklyHour;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** The only place that decides what can be booked. */
class AvailabilityService
{
    private const NOON = '12:00';

    public function __construct(private readonly ClinicSettings $settings) {}

    public function day(CarbonImmutable|string $date): DayAvailability
    {
        $date = CarbonImmutable::parse($date)->startOfDay();

        return $this->range($date, $date)[$date->toDateString()];
    }

    /**
     * Same as day(), but reads the newest committed bookings and keeps them locked. Call it
     * inside a transaction that already holds the date's daily_capacities row. A plain read
     * could return an older snapshot and miss a booking saved moments ago.
     */
    public function lockedDay(CarbonImmutable|string $date, ?int $ignoreBookingId = null): DayAvailability
    {
        $date = CarbonImmutable::parse($date)->startOfDay();

        return $this->range($date, $date, lock: true, ignoreBookingId: $ignoreBookingId)[$date->toDateString()];
    }

    /** @return array<string, DayAvailability> */
    public function month(string $month): array
    {
        $first = CarbonImmutable::createFromFormat('!Y-m', $month) ?? CarbonImmutable::now()->startOfMonth();

        return $this->range($first, $first->endOfMonth()->startOfDay());
    }

    /** @return array<string, DayAvailability> */
    public function range(CarbonImmutable $from, CarbonImmutable $to, bool $lock = false, ?int $ignoreBookingId = null): array
    {
        $between = [$from->toDateString(), $to->toDateString()];
        $weekly = WeeklyHour::all()->keyBy('weekday');
        $doctors = Doctor::active()->get();
        $overrides = ScheduleOverride::with(['doctors' => fn ($q) => $q->orderBy('sort')])
            ->whereBetween('date', $between)->get()
            ->keyBy(fn (ScheduleOverride $o) => $o->date->toDateString());
        $bookings = Booking::occupying()->whereBetween('date', $between)
            ->when($ignoreBookingId, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get(['id', 'date', 'start_time', 'end_time'])
            ->groupBy(fn (Booking $b) => $b->date->toDateString());

        $days = [];
        for ($date = $from; $date <= $to; $date = $date->addDay()) {
            $key = $date->toDateString();
            $days[$key] = $this->build(
                $date,
                $weekly->get($date->dayOfWeek),
                $overrides->get($key),
                $doctors,
                $bookings->get($key, collect()),
            );
        }

        return $days;
    }

    /**
     * @param  Collection<int, Doctor>  $doctors
     * @param  Collection<int, Booking>  $bookings
     */
    private function build(CarbonImmutable $date, ?WeeklyHour $weekly, ?ScheduleOverride $override, Collection $doctors, Collection $bookings): DayAvailability
    {
        $periods = $this->periods($weekly, $override);
        $isOpen = $periods !== [];
        $capacity = $isOpen ? ($override->max_bookings ?? $this->settings->int('default_daily_max')) : 0;
        $booked = $bookings->count();
        $left = max(0, $capacity - $booked);
        $slots = $this->slots($date, $periods, $bookings, $left);

        $inTime = array_filter($slots, fn (TimeSlot $slot) => $slot->inTime);
        $remaining = min($left, array_sum(array_column($inTime, 'remaining')));

        $doctorsIn = match (true) {
            ! $isOpen => collect(),
            $override !== null && $override->doctors->isNotEmpty() => $override->doctors->where('is_active', true)->values(),
            default => $doctors->filter(fn (Doctor $doctor) => $doctor->worksOn($date))->values(),
        };

        return new DayAvailability(
            date: $date,
            status: $this->status($date, $isOpen, $left, $slots, $inTime, $remaining),
            capacity: $capacity,
            booked: $booked,
            remaining: $remaining,
            slots: $slots,
            doctors: $doctorsIn,
            type: $override->type ?? OverrideType::Regular,
            note: $override?->note,
            opensAt: $periods[0][0] ?? null,
            closesAt: $isOpen ? $periods[array_key_last($periods)][1] : null,
        );
    }

    /**
     * @param  list<TimeSlot>  $slots
     * @param  array<int, TimeSlot>  $inTime
     */
    private function status(CarbonImmutable $date, bool $isOpen, int $left, array $slots, array $inTime, int $remaining): DayStatus
    {
        $today = CarbonImmutable::today();
        $allSlotsFull = $slots !== [] && array_all($slots, fn (TimeSlot $slot) => $slot->slotFull);

        return match (true) {
            $date < $today => DayStatus::Past,
            ! $isOpen => DayStatus::Closed,
            $date > $today->addDays($this->settings->int('booking_window_days')) => DayStatus::OutOfWindow,
            $left === 0, $allSlotsFull => DayStatus::Full,
            // Nothing is left because of the clock, so "fully booked" would be wrong.
            $inTime === [] => $date->equalTo($today) ? DayStatus::Past : DayStatus::OutOfWindow,
            $remaining === 0 => DayStatus::Full,
            $remaining <= $this->settings->int('low_slots_threshold') => DayStatus::Limited,
            default => DayStatus::Available,
        };
    }

    /**
     * Open hours as [start, end] pairs, with the lunch break already taken out.
     *
     * @return list<array{string, string}>
     */
    private function periods(?WeeklyHour $weekly, ?ScheduleOverride $override): array
    {
        $type = $override->type ?? OverrideType::Regular;

        if ($type === OverrideType::Closed || $weekly === null || ($type === OverrideType::Regular && ! $weekly->is_open)) {
            return [];
        }

        [$start, $end] = $type === OverrideType::CustomHours && $override?->start && $override->end
            ? [$override->start, $override->end]
            : [$weekly->start, $weekly->end];

        $breakStart = $weekly->break_start ?? self::NOON;
        $breakEnd = $weekly->break_end ?? $breakStart;

        $periods = match (true) {
            $type === OverrideType::MorningOnly => [[$start, min($end, $breakStart)]],
            $type === OverrideType::AfternoonOnly => [[max($start, $breakEnd), $end]],
            $weekly->break_start === null => [[$start, $end]],
            default => [[$start, min($end, $breakStart)], [max($start, $breakEnd), $end]],
        };

        return array_values(array_filter($periods, fn (array $period) => $period[0] < $period[1]));
    }

    /**
     * @param  list<array{string, string}>  $periods
     * @param  Collection<int, Booking>  $bookings
     * @return list<TimeSlot>
     */
    private function slots(CarbonImmutable $date, array $periods, Collection $bookings, int $left): array
    {
        $length = max(5, $this->settings->int('slot_minutes'));
        $perSlot = $this->settings->int('slot_capacity');
        $earliest = CarbonImmutable::now()->addMinutes($this->settings->int('lead_time_minutes'));
        $slots = [];

        foreach ($periods as [$open, $close]) {
            $closing = $date->setTimeFromTimeString($close);

            for ($at = $date->setTimeFromTimeString($open); $at->addMinutes($length) <= $closing; $at = $at->addMinutes($length)) {
                $start = $at->format('H:i');
                $end = $at->addMinutes($length)->format('H:i');
                // Overlap rather than equality, so bookings stay counted if the slot length changes.
                $taken = $bookings->filter(fn (Booking $b) => $b->start_time < $end && $b->end_time > $start)->count();
                $remaining = min($left, max(0, $perSlot - $taken));
                $inTime = $at >= $earliest;

                $slots[] = new TimeSlot($start, $end, $remaining, $inTime, $inTime && $remaining > 0, $taken >= $perSlot);
            }
        }

        return $slots;
    }
}
