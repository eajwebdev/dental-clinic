<?php

use App\Data\NewBooking;
use App\Models\Booking;
use Database\Seeders\ClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

pest()->extend(TestCase::class)->in('Concurrency');

/** Freeze time on Monday, Dec 14, 2026 at 9:00 AM Manila and load the clinic's real data. */
function openClinic(string $now = '2026-12-14 09:00'): void
{
    test()->travelTo($now);
    test()->seed(ClinicSeeder::class);
}

function fillSlot(string $date, string $start, int $count = 1, array $attributes = []): void
{
    Booking::factory()->count($count)->create(['date' => $date, 'start_time' => $start] + $attributes);
}

function newBooking(string $date = '2026-12-15', string $time = '10:00', array $overrides = []): NewBooking
{
    return new NewBooking(...$overrides + [
        'date' => $date,
        'time' => $time,
        'patientName' => 'Maria Santos',
        'patientPhone' => '09171234567',
    ]);
}
