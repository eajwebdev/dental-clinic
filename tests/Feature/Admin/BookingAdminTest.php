<?php

use App\Enums\BookingEvent;
use App\Enums\BookingStatus;
use App\Mail\BookingUpdate;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    openClinic();
    Mail::fake();
    $this->actingAs(User::factory()->create(['name' => 'Staff Sam']));
});

function manual(array $overrides = [])
{
    return test()->post('/admin/bookings', $overrides + [
        'source' => 'messenger', 'date' => '2026-12-15', 'time' => '10:00',
        'name' => 'Ana Reyes', 'phone' => '09171234567', 'is_new_patient' => false,
    ]);
}

function setStatus(Booking $booking, string $status, array $extra = [])
{
    return test()->patch("/admin/bookings/{$booking->id}/status", ['status' => $status] + $extra);
}

it('records a Messenger booking that counts toward capacity', function () {
    manual()->assertSessionHasNoErrors();

    expect(Booking::sole())->source->value->toBe('messenger')->status->toBe(BookingStatus::Confirmed)
        ->and(slotsLeft('2026-12-15', '10:00'))->toBe(1);
});

it('does not let staff record a booking as online', function () {
    manual(['source' => 'online'])->assertSessionHasErrors('source');
});

it('warns before going over a limit, then logs the override', function () {
    fillSlot('2026-12-15', '10:00', 2);

    manual()->assertSessionHasErrors(['booking', 'can_force']);
    expect(Booking::count())->toBe(2);

    manual(['force' => true])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('activity_log', ['action' => 'created', 'changes->over_limit' => true]);
});

it('does not offer an override on a closed day', function () {
    manual(['date' => '2026-12-20'])->assertSessionHasErrors('booking')->assertSessionDoesntHaveErrors('can_force');
});

it('confirms a pending booking and emails the patient', function () {
    $booking = Booking::factory()->create(['status' => 'pending', 'patient_email' => 'a@example.com']);
    setStatus($booking, 'confirmed')->assertSessionHasNoErrors();

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
    Mail::assertQueued(BookingUpdate::class, fn ($mail) => $mail->event === BookingEvent::Confirmed);
    $this->assertDatabaseHas('activity_log', ['booking_id' => $booking->id, 'action' => 'confirmed', 'user_id' => auth()->id()]);
});

it('cancels with a reason', function () {
    $booking = Booking::factory()->create();
    setStatus($booking, 'cancelled', ['reason' => 'Doctor is sick']);

    expect($booking->fresh())->status->toBe(BookingStatus::Cancelled)->cancelled_reason->toBe('Doctor is sick');
});

it('never brings back a cancelled booking, whose spot may be taken', function () {
    $booking = Booking::factory()->create(['status' => 'cancelled']);

    setStatus($booking, 'confirmed')->assertSessionHasErrors('booking');
});

it('marks a visit completed or no-show only once the day has come, and can undo it', function () {
    $future = Booking::factory()->create();
    setStatus($future, 'completed')->assertSessionHasErrors('booking');

    $today = Booking::factory()->create(['date' => '2026-12-14', 'start_time' => '08:00']);
    setStatus($today, 'no_show')->assertSessionHasNoErrors();
    expect($today->fresh()->status)->toBe(BookingStatus::NoShow);
    setStatus($today, 'confirmed')->assertSessionHasNoErrors();
    Mail::assertNothingQueued();
});

it('reschedules, keeps the reference and frees the old spot', function () {
    $booking = Booking::factory()->create(['patient_email' => 'a@example.com', 'reminded_at' => now()]);
    $this->patch("/admin/bookings/{$booking->id}/reschedule", ['date' => '2026-12-16', 'time' => '14:00'])->assertSessionHasNoErrors();

    expect($booking->fresh())
        ->reference->toBe($booking->reference)
        ->whenLabel()->toBe('Wed, Dec 16 · 2:00 PM')
        ->end_time->toBe('15:00')
        ->reminded_at->toBeNull();
    expect(slotsLeft('2026-12-15', '10:00'))->toBe(2)->and(slotsLeft('2026-12-16', '14:00'))->toBe(1);
    Mail::assertQueued(BookingUpdate::class, fn ($mail) => $mail->event === BookingEvent::Rescheduled);
});

it('checks capacity again when rescheduling, not counting the booking itself', function () {
    $booking = Booking::factory()->create();
    fillSlot('2026-12-15', '10:00');
    fillSlot('2026-12-15', '11:00', 2);
    $move = fn (array $to) => $this->patch("/admin/bookings/{$booking->id}/reschedule", $to);

    $move(['date' => '2026-12-15', 'time' => '11:00'])->assertSessionHasErrors('can_force');
    $move(['date' => '2026-12-15', 'time' => '10:00'])->assertSessionHasNoErrors();
    $move(['date' => '2026-12-15', 'time' => '11:00', 'force' => true])->assertSessionHasNoErrors();
});

it('refuses to move a booking to a day its doctor is away', function () {
    $override = ScheduleOverride::create(['date' => '2026-12-16', 'type' => 'regular']);
    $override->doctors()->attach(Doctor::firstWhere('short_name', 'Doc Feb'));
    $booking = Booking::factory()->create(['doctor_id' => Doctor::firstWhere('short_name', 'Doc Aimee')->id]);

    $this->patch("/admin/bookings/{$booking->id}/reschedule", ['date' => '2026-12-16', 'time' => '10:00'])->assertSessionHasErrors('booking');
});

it('filters and searches', function (array $query, int $found) {
    Booking::factory()->create(['patient_name' => 'Ana Reyes', 'patient_phone' => '09170000001', 'source' => 'phone']);
    Booking::factory()->create(['patient_name' => 'Ben Cruz', 'date' => '2026-12-18', 'status' => 'pending']);

    $this->get('/admin/bookings?'.http_build_query($query))->assertInertia(fn (AssertableInertia $page) => $page->has('bookings.data', $found));
})->with([
    [[], 2],
    [['search' => 'ana'], 1],
    [['search' => '0917 000 0001'], 1],
    [['search' => '%'], 0],
    [['status' => 'pending'], 1],
    [['source' => 'phone'], 1],
    [['from' => '2026-12-16', 'to' => '2026-12-31'], 1],
]);

it('exports CSV that a spreadsheet will not run as a formula', function () {
    Booking::factory()->create(['patient_name' => '=HYPERLINK("http://evil")']);

    $csv = $this->get('/admin/bookings/export')->assertOk()->streamedContent();

    expect($csv)->toContain('Reference', "'=HYPERLINK");
});

it('produces a booking slip and a daily schedule as PDF', function () {
    $booking = Booking::factory()->create();

    foreach (["/admin/bookings/{$booking->id}/slip", '/admin/daily-schedule?date=2026-12-15'] as $path) {
        $response = $this->get($path)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        expect($response->getContent())->toStartWith('%PDF');
    }
});

it('shows dashboard figures that match the bookings', function () {
    fillSlot('2026-12-14', '13:00', 2);
    Booking::factory()->create(['status' => 'pending']);
    Booking::factory()->create(['status' => 'cancelled']);

    $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Dashboard')
        ->where('counts', ['today' => 2, 'week' => 3, 'pending' => 1])
        ->where('capacity', ['booked' => 2, 'max' => 15])
        ->has('todayBookings', 2)->has('nextDays', 7));
});
