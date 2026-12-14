<?php

use App\Enums\BookingEvent;
use App\Enums\BookingStatus;
use App\Mail\BookingUpdate;
use App\Mail\ClinicNewBooking;
use App\Models\Booking;
use App\Services\Sms\NullSms;
use App\Services\Sms\SmsChannel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => openClinic('2026-12-14 18:00'));

it('reminds confirmed patients the day before, once', function () {
    Mail::fake();
    Booking::factory()->create(['patient_email' => 'yes@example.com']);
    Booking::factory()->create(['patient_email' => 'pending@example.com', 'status' => BookingStatus::Pending]);
    Booking::factory()->create(['patient_email' => 'later@example.com', 'date' => '2026-12-16']);

    $this->artisan('bookings:remind')->assertSuccessful();
    $this->artisan('bookings:remind')->assertSuccessful();

    Mail::assertQueuedCount(1);
    Mail::assertQueued(BookingUpdate::class, fn ($mail) => $mail->hasTo('yes@example.com') && $mail->event === BookingEvent::Reminder);
});

it('schedules the reminder for 6 PM Manila time', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'bookings:remind'));

    expect($event->expression)->toBe('0 18 * * *')->and((string) $event->timezone)->toBe('Asia/Manila');
});

it('renders every patient email', function (BookingEvent $event) {
    $booking = Booking::factory()->create(['cancelled_reason' => 'Clinic emergency']);
    $html = (new BookingUpdate($booking, $event))->render();

    expect($html)->toContain($booking->reference, 'Tue, Dec 15', '10:00 AM', '0955 664 7968')
        ->and(str_contains($html, 'signature='))->toBe($event !== BookingEvent::Cancelled);
})->with(BookingEvent::cases());

it('renders the clinic email', function () {
    $booking = Booking::factory()->create(['patient_name' => 'Ana <b>X</b>']);

    expect((new ClinicNewBooking($booking))->render())->toContain('Ana &lt;b&gt;X&lt;/b&gt;', $booking->reference);
});

it('uses the SMS driver that sends nothing by default', function () {
    expect(app(SmsChannel::class))->toBeInstanceOf(NullSms::class);
});
