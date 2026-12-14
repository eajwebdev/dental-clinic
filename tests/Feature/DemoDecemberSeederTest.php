<?php

use App\Enums\BookingStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Services\AvailabilityService;
use Database\Seeders\December2026Seeder;
use Database\Seeders\DemoBookingSeeder;
use Database\Seeders\DemoDecemberSeeder;
use Database\Seeders\DemoPaymentSeeder;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    openClinic('2026-12-14 13:30');
    $this->seed(December2026Seeder::class);
    User::factory()->create();
});

it('fills December 1 to 14 only, within every limit, without emailing anyone', function () {
    Queue::fake();
    $this->seed(DemoBookingSeeder::class);
    Queue::assertNothingPushed();
    $this->seed(DemoDecemberSeeder::class);

    Queue::assertNothingPushed();
    expect(Booking::min('date'))->toStartWith('2026-12-01')
        ->and(Booking::max('date'))->toStartWith('2026-12-14')
        ->and(Booking::count())->toBeGreaterThan(110)
        ->and(Booking::where('patient_name', 'like', '%(demo)%')->count())->toBe(0)
        ->and(Booking::where('date', '<', '2026-12-14')->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])->count())->toBe(0)
        ->and(Booking::where('status', BookingStatus::Pending)->count())->toBeGreaterThan(0)
        ->and(Booking::distinct()->pluck('status'))->toHaveCount(5)
        ->and(ActivityLog::where('action', 'rescheduled')->count())->toBeGreaterThan(0)
        ->and(ActivityLog::whereJsonContains('changes->over_limit', true)->count())->toBe(0)
        ->and(now()->format('Y-m-d H:i'))->toBe('2026-12-14 13:30');

    foreach (app(AvailabilityService::class)->range(now()->startOfMonth(), now()) as $day) {
        expect($day->booked)->toBeLessThanOrEqual($day->capacity);
    }
});

it('adds nothing when the dates already have bookings', function () {
    Booking::factory()->create(['date' => '2026-12-03']);
    $this->seed(DemoDecemberSeeder::class);

    expect(Booking::count())->toBe(1);
});

it('gives every completed visit one payment, even when run twice', function () {
    $this->seed(DemoDecemberSeeder::class);
    $this->seed(DemoPaymentSeeder::class);

    expect(Payment::count())->toBe(Booking::where('status', BookingStatus::Completed)->count())
        ->and(Payment::where('paid_at', '>', now())->count())->toBe(0);
});

it('skips whatever has not happened yet', function () {
    $this->travelTo('2026-12-05 10:30');
    $this->seed(DemoDecemberSeeder::class);

    expect(Booking::where('created_at', '>', now())->count())->toBe(0)
        ->and(Booking::where('status', BookingStatus::Completed)->max('date'))->toStartWith('2026-12-05');
});
