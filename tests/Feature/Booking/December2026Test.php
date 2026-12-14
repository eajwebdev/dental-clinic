<?php

use App\Enums\DayStatus;
use App\Services\AvailabilityService;
use Database\Seeders\December2026Seeder;

beforeEach(function () {
    openClinic('2026-12-01 07:00');
    $this->seed(December2026Seeder::class);
});

it('matches the posted schedule', function (int $date, int $slots, array $doctors) {
    $day = app(AvailabilityService::class)->day(sprintf('2026-12-%02d', $date));

    expect($day->status === DayStatus::Closed)->toBe($slots === 0)
        ->and($day->slots)->toHaveCount($slots)
        ->and($day->doctors->pluck('short_name')->all())->toBe($doctors);
})->with(function () {
    $both = ['Doc Aimee', 'Doc Feb'];
    foreach (range(1, 31) as $date) {
        yield "Dec {$date}" => match (true) {
            in_array($date, [4, 13, 7, 14]) => [$date, 4, ['Doc Aimee']],
            in_array($date, [6, 20, 27, 24, 25, 26, 31]) => [$date, 0, []],
            $date >= 17 => [$date, 8, ['Doc Feb']],
            default => [$date, 8, $both],
        };
    }
});

it('opens the right half of each half day', function (int $date, string $first) {
    expect(app(AvailabilityService::class)->day(sprintf('2026-12-%02d', $date))->slots[0]->start)->toBe($first);
})->with([[4, '08:00'], [13, '08:00'], [7, '13:00'], [14, '13:00']]);

it('can be seeded twice without changes', function () {
    $this->seed(December2026Seeder::class);

    $this->assertDatabaseCount('schedule_overrides', 17);
});
