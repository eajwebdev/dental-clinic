<?php

use App\Enums\BookingFailure;
use App\Enums\BookingMode;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\OverrideType;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Services\BookingService;
use App\Services\ClinicSettings;

beforeEach(fn () => openClinic());

function expectFailure(BookingFailure $failure, Closure $callback): void
{
    $before = Booking::count();

    try {
        $callback();
    } catch (BookingException $e) {
        expect($e->failure)->toBe($failure)->and(Booking::count())->toBe($before);

        return;
    }

    test()->fail("Expected the booking to fail with {$failure->value}.");
}

function bookOnline(mixed ...$args): Booking
{
    return app(BookingService::class)->bookOnline(newBooking(...$args));
}

it('creates a pending online booking', function () {
    $booking = bookOnline();

    expect($booking->reference)->toBe('ADC-20261215-0001')
        ->and($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->source)->toBe(BookingSource::Online)
        ->and($booking->end_time)->toBe('11:00')
        ->and($booking->whenLabel())->toBe('Tue, Dec 15 · 10:00 AM')
        ->and($booking->patient->phone)->toBe('09171234567');
});

it('confirms straight away when confirmation is off', function () {
    app(ClinicSettings::class)->update(['require_confirmation' => false]);

    expect(bookOnline()->status)->toBe(BookingStatus::Confirmed);
});

it('never reuses a reference, even after a deletion', function () {
    bookOnline()->forceDelete();

    expect(bookOnline()->reference)->toBe('ADC-20261215-0002');
});

it('stops at the slot limit', function () {
    fillSlot('2026-12-15', '10:00', 2);

    expectFailure(BookingFailure::SlotFull, fn () => bookOnline());
    expect(bookOnline('2026-12-15', '11:00')->exists)->toBeTrue();
});

it('stops at the daily limit', function () {
    ScheduleOverride::create(['date' => '2026-12-15', 'type' => OverrideType::Regular, 'max_bookings' => 1]);
    fillSlot('2026-12-15', '08:00');

    expectFailure(BookingFailure::DayFull, fn () => bookOnline());
});

it('frees the spot when a booking is cancelled', function () {
    fillSlot('2026-12-15', '10:00', 2);
    Booking::first()->update(['status' => BookingStatus::Cancelled]);

    expect(bookOnline()->exists)->toBeTrue();
});

it('rejects bad dates and times', function (BookingFailure $failure, string $date, string $time) {
    expectFailure($failure, fn () => bookOnline($date, $time));
})->with([
    'Sunday' => [BookingFailure::Closed, '2026-12-20', '10:00'],
    'lunch break' => [BookingFailure::SlotUnavailable, '2026-12-15', '12:00'],
    'off the grid' => [BookingFailure::SlotUnavailable, '2026-12-15', '10:15'],
    'after closing' => [BookingFailure::SlotUnavailable, '2026-12-15', '17:00'],
    'inside lead time' => [BookingFailure::TooSoon, '2026-12-14', '10:00'],
    'yesterday' => [BookingFailure::OutOfWindow, '2026-12-12', '10:00'],
    'beyond the window' => [BookingFailure::OutOfWindow, '2027-01-14', '10:00'],
]);

it('rejects the closed half of a half day', function () {
    ScheduleOverride::create(['date' => '2026-12-15', 'type' => OverrideType::MorningOnly]);

    expectFailure(BookingFailure::SlotUnavailable, fn () => bookOnline('2026-12-15', '14:00'));
});

it('follows the booking mode', function (BookingMode $mode, bool $allowed) {
    app(ClinicSettings::class)->update(['booking_mode' => $mode->value]);

    $allowed
        ? expect(bookOnline()->exists)->toBeTrue()
        : expectFailure(BookingFailure::OnlineDisabled, fn () => bookOnline());
})->with([
    [BookingMode::Online, true],
    [BookingMode::Both, true],
    [BookingMode::Messenger, false],
]);

it('rejects a doctor who is not in', function () {
    $feb = Doctor::firstWhere('short_name', 'Doc Feb');
    $override = ScheduleOverride::create(['date' => '2026-12-15', 'type' => OverrideType::Regular]);
    $override->doctors()->attach(Doctor::firstWhere('short_name', 'Doc Aimee'));

    expectFailure(BookingFailure::DoctorUnavailable, fn () => bookOnline('2026-12-15', '10:00', ['doctorId' => $feb->id]));
});

it('lets staff record Messenger bookings while online booking is off', function () {
    app(ClinicSettings::class)->update(['booking_mode' => 'messenger']);

    $booking = app(BookingService::class)->bookByStaff(newBooking(), BookingSource::Messenger);

    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->source)->toBe(BookingSource::Messenger);
});

it('lets staff book a walk-in for the current hour', function () {
    $this->travelTo('2026-12-14 10:20');

    expect(app(BookingService::class)->bookByStaff(newBooking('2026-12-14', '10:00'), BookingSource::WalkIn)->exists)->toBeTrue();
});

it('lets staff exceed a full slot only when they confirm', function () {
    fillSlot('2026-12-15', '10:00', 2);
    $service = app(BookingService::class);

    expectFailure(BookingFailure::SlotFull, fn () => $service->bookByStaff(newBooking(), BookingSource::Phone));
    expect($service->bookByStaff(newBooking(), BookingSource::Phone, force: true)->exists)->toBeTrue();
});

it('never lets staff book a closed day', function () {
    expectFailure(BookingFailure::Closed, fn () => app(BookingService::class)
        ->bookByStaff(newBooking('2026-12-20'), BookingSource::Phone, force: true));
});

it('links repeat visits to one patient but keeps family members apart', function () {
    $first = bookOnline();
    $again = bookOnline('2026-12-16', '10:00', ['patientName' => '  maria   SANTOS ']);
    $child = bookOnline('2026-12-16', '10:00', ['patientName' => 'Juan Santos']);

    expect($again->patient_id)->toBe($first->patient_id)
        ->and($child->patient_id)->not->toBe($first->patient_id);
});

it('lets staff use a free spot in the current hour when only the later times are full', function () {
    $this->travelTo('2026-12-15 13:55');
    fillSlot('2026-12-15', '16:00', 2);

    $booking = app(BookingService::class)->bookByStaff(newBooking(time: '14:00'), BookingSource::WalkIn);

    expect($booking->start_time)->toBe('14:00');
});
