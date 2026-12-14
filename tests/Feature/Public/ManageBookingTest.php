<?php

use App\Enums\BookingStatus;
use App\Mail\BookingUpdate;
use App\Models\Booking;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    openClinic();
    Mail::fake();
    $this->booking = Booking::factory()->create(['patient_email' => 'maria@example.com', 'admin_notes' => 'private note']);
});

it('shows the booking without staff notes', function () {
    $this->get($this->booking->manageUrl())->assertOk()
        ->assertDontSee('private note')
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Public/ManageBooking')
            ->where('booking.reference', $this->booking->reference)
            ->where('canCancel', true));
});

it('refuses unsigned or altered links', function () {
    $this->get("/booking/{$this->booking->cancel_token}")->assertForbidden();
    $this->get($this->booking->manageUrl().'x')->assertForbidden();
    $this->post("/booking/{$this->booking->cancel_token}/cancel")->assertForbidden();
    expect($this->booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});

it('keeps personal details out of the link', function () {
    expect($this->booking->manageUrl())->not->toContain($this->booking->reference)->not->toContain($this->booking->patient_phone);
});

it('cancels, frees the spot and sends an email', function () {
    $this->post($this->booking->cancelUrl(), ['reason' => 'Out of town'])->assertRedirect();

    expect($this->booking->fresh())
        ->status->toBe(BookingStatus::Cancelled)
        ->cancelled_reason->toBe('Out of town');
    Mail::assertQueued(BookingUpdate::class);
    $this->assertDatabaseHas('activity_log', ['booking_id' => $this->booking->id, 'action' => 'cancelled']);
});

it('respects the cancellation cutoff', function (string $now, bool $allowed) {
    $this->travelTo($now);
    $this->post($this->booking->cancelUrl());

    expect($this->booking->fresh()->status === BookingStatus::Cancelled)->toBe($allowed);
})->with([
    'exactly 24 hours before' => ['2026-12-14 10:00', true],
    'one minute late' => ['2026-12-14 10:01', false],
    'after the visit' => ['2026-12-16 10:00', false],
]);

it('does not cancel twice', function () {
    $this->post($this->booking->cancelUrl());
    $this->post($this->booking->cancelUrl())->assertSessionHasErrors('booking');
    Mail::assertQueuedCount(1);
});

it('downloads a calendar file in the right time zone', function () {
    $ics = $this->get($this->booking->icsUrl())->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();

    expect($ics)->toContain("DTSTART:20261215T020000Z\r\n", "DTEND:20261215T030000Z\r\n");
});
