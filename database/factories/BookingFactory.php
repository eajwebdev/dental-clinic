<?php

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => 'ADC-TEST-'.Str::upper(Str::random(10)),
            'date' => '2026-12-15',
            'start_time' => '10:00',
            'end_time' => fn (array $a) => CarbonImmutable::parse($a['start_time'])->addHour()->format('H:i'),
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'patient_name' => fake()->name(),
            'patient_phone' => '09'.fake()->numerify('#########'),
            'cancel_token' => Str::random(40),
        ];
    }
}
