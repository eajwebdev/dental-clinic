<?php

namespace Database\Seeders;

use App\Data\NewBooking;
use App\Enums\BookingSource;
use App\Models\Booking;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** Made-up patients for local development: one full day, two nearly full, the rest light. */
class DemoBookingSeeder extends Seeder
{
    public function run(AvailabilityService $availability, BookingService $bookings): void
    {
        if (Booking::withTrashed()->exists()) {
            return;
        }

        $today = CarbonImmutable::today();
        $openDays = collect($availability->range($today->addDay(), $today->addDays(16)))
            ->filter(fn ($day) => $day->isOpen())->values();
        $services = Service::pluck('id')->all();
        $sources = [BookingSource::Messenger, BookingSource::WalkIn, BookingSource::Phone];
        $names = ['Ana Reyes', 'Ben Cruz', 'Carla Diaz', 'Dan Flores', 'Ella Ramos', 'Franco Lim', 'Gina Torres', 'Hector Uy'];
        $n = 0;

        foreach ([3, 15, 13, 5, 2, 12, 1] as $i => $count) {
            $day = $openDays->get($i);

            foreach (range(0, min($count, $day->capacity) - 1) as $j) {
                $bookings->bookByStaff(new NewBooking(
                    date: $day->date->toDateString(),
                    time: $day->slots[$j % count($day->slots)]->start,
                    patientName: $names[$n % 8].' (demo)',
                    patientPhone: sprintf('0900000%04d', $n % 8),
                    serviceId: $services[$n % count($services)],
                ), $sources[$n % 3]);
                $n++;
            }
        }
    }
}
