<?php

use App\Enums\BookingStatus;
use App\Mail\BookingUpdate;
use App\Mail\ClinicNewBooking;
use App\Models\Booking;
use App\Services\ClinicSettings;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    openClinic();
    Mail::fake();
});

function submit(array $overrides = [])
{
    return test()->from('/')->post('/bookings', $overrides + [
        'date' => '2026-12-15',
        'time' => '10:00',
        'name' => 'Maria Santos',
        'phone' => '0917 123 4567',
        'email' => 'maria@example.com',
        'is_new_patient' => true,
        'consent' => true,
    ]);
}

it('books and returns a reference, calendar links and a manage link', function () {
    submit()->assertRedirect('/')->assertSessionHasNoErrors();

    $booking = Booking::sole();
    $booked = session('booked');

    expect($booking->patient_phone)->toBe('09171234567')
        ->and($booking->consent_at)->not->toBeNull()
        ->and($booked['reference'])->toBe('ADC-20261215-0001')
        ->and($booked['googleUrl'])->toContain('20261215T020000Z%2F20261215T030000Z');
    $this->get($booked['manageUrl'])->assertOk();
});

it('emails the patient and the clinic', function () {
    submit();

    Mail::assertQueued(BookingUpdate::class, fn ($mail) => $mail->hasTo('maria@example.com'));
    Mail::assertQueued(ClinicNewBooking::class, fn ($mail) => $mail->hasTo('docaimeealipan@gmail.com'));
});

it('works without an email address', function () {
    submit(['email' => ''])->assertSessionHasNoErrors();

    Mail::assertNotQueued(BookingUpdate::class);
    Mail::assertQueued(ClinicNewBooking::class);
});

it('keeps the booking when email fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('mail down'));

    submit()->assertSessionHasNoErrors();
    expect(Booking::count())->toBe(1);
});

it('accepts common ways to write a PH mobile number', function (string $phone) {
    submit(['phone' => $phone])->assertSessionHasNoErrors();

    expect(Booking::sole()->patient_phone)->toBe('09171234567');
})->with(['09171234567', '+63 917 123 4567', '639171234567', '0917-123-4567', '9171234567']);

it('rejects bad input', function (array $input, string $field) {
    submit($input)->assertSessionHasErrors($field);
    expect(Booking::count())->toBe(0);
})->with([
    'landline' => [['phone' => '0354001234'], 'phone'],
    'short number' => [['phone' => '0917123'], 'phone'],
    'no name' => [['name' => ''], 'name'],
    'bad email' => [['email' => 'nope'], 'email'],
    'no consent' => [['consent' => false], 'consent'],
    'bad date' => [['date' => 'tomorrow'], 'date'],
    'unknown service' => [['service_id' => 999], 'service_id'],
    'filled honeypot' => [['website' => 'http://spam.test'], 'booking'],
]);

it('tells the visitor when the slot was just taken', function () {
    fillSlot('2026-12-15', '10:00', 2);

    submit()->assertSessionHasErrors(['slot' => 'That time was just taken. Please choose another time.']);
});

it('refuses online bookings in Messenger mode', function () {
    app(ClinicSettings::class)->update(['booking_mode' => 'messenger']);

    submit()->assertSessionHasErrors('slot');
    expect(Booking::count())->toBe(0);
});

it('warns once about a second booking on the same day', function () {
    submit();
    submit(['time' => '14:00'])->assertSessionHasErrors('duplicate');
    expect(Booking::count())->toBe(1);

    submit(['time' => '14:00', 'confirm_duplicate' => true])->assertSessionHasNoErrors();
    expect(Booking::count())->toBe(2);
});

it('does not warn about a cancelled booking', function () {
    submit();
    Booking::sole()->update(['status' => BookingStatus::Cancelled]);

    submit()->assertSessionHasNoErrors();
});

it('limits bookings per phone and per connection', function () {
    foreach (['08:00', '09:00', '10:00', '11:00', '13:00'] as $time) {
        submit(['time' => $time, 'confirm_duplicate' => true])->assertSessionHasNoErrors();
    }

    submit(['time' => '14:00', 'phone' => '09180000000'])->assertSessionHasErrors('booking');
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9']);
    submit(['time' => '14:00', 'confirm_duplicate' => true])->assertSessionHasErrors('booking');
    submit(['time' => '14:00', 'phone' => '09180000000'])->assertSessionHasNoErrors();
});

it('limits how many phone numbers one visitor can check for bookings', function () {
    submit();
    foreach (range(1, 4) as $try) {
        submit(['time' => '14:00'])->assertSessionHasErrors('duplicate');
    }

    submit(['time' => '14:00'])->assertSessionHasErrors('booking')->assertSessionDoesntHaveErrors('duplicate');
});
