<?php

use App\Models\User;

beforeEach(fn () => openClinic());

it('keeps guests out of the admin panel', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/admin', '/admin/bookings', '/admin/bookings/export', '/admin/settings', '/admin/patients', '/admin/clock', '/admin/expenses']);

it('lets staff manage bookings but not the clinic setup', function () {
    $this->actingAs(User::factory()->create());

    foreach (['/admin', '/admin/bookings', '/admin/calendar', '/admin/patients', '/admin/clock', '/admin/inventory'] as $path) {
        $this->get($path)->assertOk();
    }
    foreach (['sales', 'expenses', 'attendance', 'employees', 'schedule', 'settings', 'users', 'doctors', 'services', 'gallery', 'activity'] as $page) {
        $this->get("/admin/{$page}")->assertForbidden();
    }
    $this->put('/admin/settings', ['booking_mode' => 'messenger'])->assertForbidden();
    $this->post('/admin/schedule/dates', [])->assertForbidden();
    $this->post('/admin/users', [])->assertForbidden();
});

it('lets admins open every page', function (string $page) {
    $this->actingAs(User::factory()->admin()->create())->get("/admin/{$page}")->assertOk();
})->with(['', 'bookings', 'calendar', 'patients', 'clock', 'inventory', 'sales', 'expenses', 'attendance', 'employees', 'schedule', 'settings', 'users', 'doctors', 'services', 'gallery', 'activity']);

it('has no public sign-up', function () {
    $this->get('/register')->assertNotFound();
});
