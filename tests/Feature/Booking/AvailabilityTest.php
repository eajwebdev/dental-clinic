<?php

use App\Enums\BookingStatus;
use App\Enums\DayStatus;
use App\Enums\OverrideType;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Models\WeeklyHour;
use App\Services\AvailabilityService;
use App\Services\ClinicSettings;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => openClinic());

function day(string $date)
{
    return app(AvailabilityService::class)->day($date);
}

function override(string $date, OverrideType $type, array $attributes = []): ScheduleOverride
{
    return ScheduleOverride::create(['date' => $date, 'type' => $type] + $attributes);
}

const ALL_TIMES = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];

it('runs on Manila time', function () {
    expect(config('app.timezone'))->toBe('Asia/Manila')
        ->and(now()->getOffset())->toBe(8 * 3600);
});

it('builds hourly slots around the lunch break', function () {
    expect(array_column(day('2026-12-15')->slots, 'start'))->toBe(ALL_TIMES);
});

it('follows the slot length setting and never runs past closing', function () {
    app(ClinicSettings::class)->update(['slot_minutes' => 90]);

    expect(array_column(day('2026-12-15')->slots, 'start'))->toBe(['08:00', '09:30', '13:00', '14:30']);
});

it('is closed on Sundays', function () {
    $day = day('2026-12-20');

    expect($day->status)->toBe(DayStatus::Closed)
        ->and($day->capacity)->toBe(0)
        ->and($day->slots)->toBe([]);
});

it('is closed on a date marked closed and shows the reason', function () {
    override('2026-12-25', OverrideType::Closed, ['note' => 'Christmas Day']);

    expect(day('2026-12-25')->status)->toBe(DayStatus::Closed)
        ->and(day('2026-12-25')->note)->toBe('Christmas Day');
});

it('opens only half the day', function (OverrideType $type, array $times) {
    override('2026-12-15', $type);

    expect(array_column(day('2026-12-15')->slots, 'start'))->toBe($times);
})->with([
    'morning' => [OverrideType::MorningOnly, ['08:00', '09:00', '10:00', '11:00']],
    'afternoon' => [OverrideType::AfternoonOnly, ['13:00', '14:00', '15:00', '16:00']],
]);

it('can open a normally closed Sunday as a half day', function () {
    override('2026-12-20', OverrideType::MorningOnly);

    expect(day('2026-12-20')->status)->toBe(DayStatus::Available)
        ->and(day('2026-12-20')->slots)->toHaveCount(4);
});

it('splits a half day at noon when there is no lunch break', function () {
    WeeklyHour::query()->update(['break_start' => null, 'break_end' => null]);
    override('2026-12-15', OverrideType::AfternoonOnly);

    expect(array_column(day('2026-12-15')->slots, 'start'))->toBe(['12:00', '13:00', '14:00', '15:00', '16:00']);
});

it('uses custom hours and still skips lunch', function () {
    override('2026-12-15', OverrideType::CustomHours, ['start' => '10:00', 'end' => '15:00']);

    expect(array_column(day('2026-12-15')->slots, 'start'))->toBe(['10:00', '11:00', '13:00', '14:00']);
});

it('uses the default daily max unless the date has its own', function () {
    override('2026-12-16', OverrideType::Regular, ['max_bookings' => 4]);

    expect(day('2026-12-15')->capacity)->toBe(15)
        ->and(day('2026-12-16')->capacity)->toBe(4);
});

it('is full when the daily max is reached', function () {
    override('2026-12-15', OverrideType::Regular, ['max_bookings' => 3]);
    fillSlot('2026-12-15', '08:00', 2);
    fillSlot('2026-12-15', '09:00');

    $day = day('2026-12-15');

    expect($day->status)->toBe(DayStatus::Full)
        ->and($day->remaining)->toBe(0)
        ->and(collect($day->slots)->every(fn ($slot) => $slot->remaining === 0))->toBeTrue();
});

it('is full when every slot is full even below the daily max', function () {
    app(ClinicSettings::class)->update(['default_daily_max' => 50]);
    foreach (ALL_TIMES as $time) {
        fillSlot('2026-12-15', $time, 2);
    }

    expect(day('2026-12-15')->status)->toBe(DayStatus::Full);
});

it('turns limited at the threshold', function () {
    override('2026-12-15', OverrideType::Regular, ['max_bookings' => 5]);
    fillSlot('2026-12-15', '08:00');
    expect(day('2026-12-15')->status)->toBe(DayStatus::Available);

    fillSlot('2026-12-15', '09:00');
    expect(day('2026-12-15')->status)->toBe(DayStatus::Limited)
        ->and(day('2026-12-15')->remaining)->toBe(3);
});

it('never shows more spots than the open slots can take', function () {
    override('2026-12-15', OverrideType::MorningOnly);

    expect(day('2026-12-15')->remaining)->toBe(8);
});

it('counts every booking except cancelled and deleted ones', function () {
    foreach (BookingStatus::cases() as $status) {
        fillSlot('2026-12-15', '08:00', 1, ['status' => $status]);
    }
    Booking::factory()->create(['date' => '2026-12-15'])->delete();

    expect(day('2026-12-15')->booked)->toBe(4);
});

it('counts Messenger, walk-in and phone bookings', function (string $source) {
    fillSlot('2026-12-15', '10:00', 2, ['source' => $source]);

    expect(day('2026-12-15')->slot('10:00')->remaining)->toBe(0)
        ->and(day('2026-12-15')->booked)->toBe(2);
})->with(['messenger', 'walk_in', 'phone']);

it('counts a booking against every slot it overlaps', function () {
    fillSlot('2026-12-15', '09:30', 2, ['end_time' => '10:30']);

    expect(day('2026-12-15')->slot('09:00')->remaining)->toBe(0)
        ->and(day('2026-12-15')->slot('10:00')->remaining)->toBe(0)
        ->and(day('2026-12-15')->slot('11:00')->remaining)->toBe(2);
});

it('closes slots inside the lead time', function () {
    $day = day('2026-12-14');

    expect($day->slot('10:00')->bookable)->toBeFalse()
        ->and($day->slot('11:00')->bookable)->toBeTrue();
});

it('is past once no time is left today, not fully booked', function () {
    $this->travelTo('2026-12-14 15:30');

    expect(day('2026-12-14')->status)->toBe(DayStatus::Past);
});

it('is full today when every time still ahead is taken', function () {
    $this->travelTo('2026-12-14 13:30');
    fillSlot('2026-12-14', '16:00', 2);

    expect(day('2026-12-14')->status)->toBe(DayStatus::Full);
});

it('respects the booking window', function () {
    expect(day('2026-12-12')->status)->toBe(DayStatus::Past)
        ->and(day('2027-01-13')->status)->toBe(DayStatus::Available)
        ->and(day('2027-01-14')->status)->toBe(DayStatus::OutOfWindow);
});

it('returns every day of a month with a fixed number of queries', function () {
    DB::enableQueryLog();
    $days = app(AvailabilityService::class)->month('2026-12');

    expect($days)->toHaveCount(31)
        ->and(count(DB::getQueryLog()))->toBeLessThan(10);
});

it('lists the doctors who are in', function () {
    $override = override('2026-12-17', OverrideType::Regular);
    $override->doctors()->attach(Doctor::firstWhere('short_name', 'Doc Feb'));

    expect(day('2026-12-16')->doctors->pluck('short_name')->all())->toBe(['Doc Aimee', 'Doc Feb'])
        ->and(day('2026-12-17')->doctors->pluck('short_name')->all())->toBe(['Doc Feb']);
});
