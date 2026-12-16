<?php

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    openClinic('2026-12-15 11:00');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function pay(Booking $booking, array $overrides = [])
{
    return test()->post("/admin/bookings/{$booking->id}/payments", $overrides + ['amount' => 1500, 'method' => 'gcash', 'reference' => '9021']);
}

it('records a payment and adds it to sales', function () {
    $booking = Booking::factory()->create(['status' => 'completed']);
    pay($booking)->assertSessionHasNoErrors();

    expect(Payment::sole())->amount->toBe(1500)->received_by->toBe($this->admin->id);
    $this->assertDatabaseHas('activity_log', ['booking_id' => $booking->id, 'action' => 'paid']);
    $this->get('/admin/sales')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('totals', ['today' => 1500, 'week' => 1500, 'month' => 1500, 'expenses' => 0])
        ->where('days.14.total', 1500)
        ->where('methods.0.name', 'GCash')
        ->where('services.0.total', 1500)
        ->has('payments.data', 1));
    $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('salesToday', 1500));
    $this->get("/admin/bookings/{$booking->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('payments.0.amount', 1500));
});

it('adds up several payments, and keeps each day and month apart', function () {
    $booking = Booking::factory()->create();
    foreach (['2026-12-15 11:00' => 500, '2026-12-15 23:59:30' => 700, '2026-12-16 00:00' => 900, '2027-01-04 09:00' => 100] as $at => $amount) {
        $this->travelTo($at);
        pay($booking, ['amount' => $amount])->assertSessionHasNoErrors();
    }

    $this->get('/admin/sales?month=2026-12')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('totals.month', 2100)->where('totals.today', 100)->where('days.14.total', 1200)->where('days.15.total', 900));
});

it('refuses payments on bookings that did not happen', function (string $status) {
    pay(Booking::factory()->create(['status' => $status]))->assertSessionHasErrors('amount');
    expect(Payment::count())->toBe(0);
})->with(['pending', 'cancelled', 'no_show']);

it('checks the amount and method', function (array $bad, string $field) {
    pay(Booking::factory()->create(), $bad)->assertSessionHasErrors($field);
})->with([
    [['amount' => 0], 'amount'], [['amount' => -50], 'amount'], [['amount' => '12.50'], 'amount'],
    [['amount' => ''], 'amount'], [['method' => 'utang'], 'method'],
]);

it('takes a voided payment off sales but keeps it on record', function () {
    $booking = Booking::factory()->create();
    pay($booking);
    $payment = Payment::sole();
    $this->patch("/admin/payments/{$payment->id}/void")->assertSessionHasNoErrors();
    $this->patch("/admin/payments/{$payment->id}/void");

    $this->assertDatabaseCount('payments', 1);
    expect($booking->activity()->where('action', 'payment_voided')->count())->toBe(1);
    $this->get('/admin/sales')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('totals.month', 0)->has('methods', 0)->where('payments.data.0.voided', true));
});

it('lets staff record payments but not void them or see sales', function () {
    $this->actingAs(User::factory()->create());
    pay(Booking::factory()->create())->assertSessionHasNoErrors();

    $this->patch('/admin/payments/'.Payment::sole()->id.'/void')->assertForbidden();
    $this->get('/admin/sales')->assertForbidden();
    $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('salesToday', null));
});
