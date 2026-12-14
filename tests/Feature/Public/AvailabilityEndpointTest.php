<?php

use App\Enums\OverrideType;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Services\ClinicSettings;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => openClinic());

function slotsLeft(string $date, string $time): int
{
    $days = collect(test()->getJson('/availability?month='.substr($date, 0, 7))->assertOk()->json('days'));

    return collect($days->firstWhere('date', $date)['slots'])->firstWhere('time', $time)['remaining'];
}

it('returns a whole month without patient details or booking counts', function () {
    fillSlot('2026-12-15', '10:00', 1, ['patient_name' => 'Secret Person', 'patient_phone' => '09991112222']);

    $response = $this->getJson('/availability?month=2026-12')->assertOk()->assertJsonCount(31, 'days');
    $day = collect($response->json('days'))->firstWhere('date', '2026-12-15');

    expect($day)->toHaveKeys(['date', 'status', 'type', 'remaining', 'note', 'opens', 'closes', 'doctors', 'slots'])
        ->not->toHaveKeys(['booked', 'capacity'])
        ->and($day['slots'][2])->toBe(['time' => '10:00', 'end' => '11:00', 'remaining' => 1, 'bookable' => true])
        ->and($response->getContent())->not->toContain('Secret')->not->toContain('0999');
});

it('rejects a bad month', function (string $month) {
    $this->getJson('/availability?month='.$month)->assertStatus(422);
})->with(['', '2026-13', 'december', '2026-12-01', '1999-01', '2099-01']);

it('caches, and refreshes as soon as something changes', function (string $change, int $expected) {
    expect(slotsLeft('2026-12-15', '10:00'))->toBe(2);

    match ($change) {
        'booking' => Booking::factory()->create(),
        'override' => ScheduleOverride::create(['date' => '2026-12-15', 'type' => OverrideType::Regular, 'max_bookings' => 1]),
        'setting' => app(ClinicSettings::class)->update(['slot_capacity' => 5]),
    };

    expect(slotsLeft('2026-12-15', '10:00'))->toBe($expected);
})->with([['booking', 1], ['override', 1], ['setting', 5]]);

it('serves repeat requests from the cache', function () {
    slotsLeft('2026-12-15', '10:00');
    DB::enableQueryLog();
    slotsLeft('2026-12-15', '10:00');

    expect(collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'bookings')))->toBeEmpty();
});

it('refreshes when a doctor is deactivated', function () {
    $doctors = fn () => collect($this->getJson('/availability?month=2026-12')->json('days'))->firstWhere('date', '2026-12-15')['doctors'];
    expect($doctors())->toHaveCount(2);
    Doctor::firstWhere('short_name', 'Doc Feb')->update(['is_active' => false]);
    expect($doctors())->toHaveCount(1);
});
