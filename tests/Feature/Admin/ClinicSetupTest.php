<?php

use App\Enums\DayStatus;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\GalleryImage;
use App\Models\Patient;
use App\Models\ScheduleOverride;
use App\Models\Service;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\ClinicSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    openClinic();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function saveDates(array $dates, array $values)
{
    return test()->post('/admin/schedule/dates', ['dates' => $dates] + $values);
}

it('changes many dates at once', function () {
    $feb = Doctor::firstWhere('short_name', 'Doc Feb');
    saveDates(['2026-12-21', '2026-12-22'], ['type' => 'morning_only', 'doctor_ids' => [$feb->id], 'max_bookings' => 5, 'note' => 'Short day'])
        ->assertSessionHasNoErrors();

    $day = app(AvailabilityService::class)->day('2026-12-22');
    expect($day->capacity)->toBe(5)->and($day->slots)->toHaveCount(4)->and($day->doctors->pluck('id')->all())->toBe([$feb->id])
        ->and(ScheduleOverride::count())->toBe(2);

    $this->delete('/admin/schedule/dates', ['dates' => ['2026-12-21', '2026-12-22']])->assertSessionHasNoErrors();
    expect(ScheduleOverride::count())->toBe(0);
});

it('refreshes the public calendar when only the doctors change', function () {
    saveDates(['2026-12-15'], ['type' => 'regular', 'doctor_ids' => []]);
    $doctors = fn () => collect($this->getJson('/availability?month=2026-12')->json('days'))->firstWhere('date', '2026-12-15')['doctors'];
    expect($doctors())->toHaveCount(2);
    saveDates(['2026-12-15'], ['type' => 'regular', 'doctor_ids' => [Doctor::first()->id]]);
    expect($doctors())->toHaveCount(1);
});

it('lists affected bookings before closing a day, and never cancels them itself', function () {
    $booking = Booking::factory()->create(['patient_name' => 'Ana Reyes']);

    saveDates(['2026-12-15'], ['type' => 'closed'])->assertSessionHasErrors('conflicts');
    expect(session('errors')->first('conflicts'))->toContain('Ana Reyes')->and(ScheduleOverride::count())->toBe(0);

    saveDates(['2026-12-15'], ['type' => 'closed', 'confirm' => true])->assertSessionHasNoErrors();
    expect(app(AvailabilityService::class)->day('2026-12-15')->status)->toBe(DayStatus::Closed)
        ->and($booking->fresh()->status->value)->toBe('confirmed');
});

it('only warns about bookings that no longer fit', function () {
    Booking::factory()->create();

    saveDates(['2026-12-15'], ['type' => 'morning_only'])->assertSessionHasNoErrors();
    saveDates(['2026-12-15'], ['type' => 'afternoon_only'])->assertSessionHasErrors('conflicts');
});

it('rejects custom hours that end before they start', function () {
    saveDates(['2026-12-15'], ['type' => 'custom_hours', 'start' => '15:00', 'end' => '10:00'])->assertSessionHasErrors('end');
    saveDates(['2026-12-15'], ['type' => 'custom_hours'])->assertSessionHasErrors(['start', 'end']);
});

it('updates weekly hours and warns about bookings outside them', function () {
    $week = fn (bool $tuesdayOpen) => ['hours' => array_map(fn (int $day) => [
        'weekday' => $day, 'is_open' => $day === 2 ? $tuesdayOpen : $day !== 0,
        'start' => '09:00', 'end' => '16:00', 'break_start' => '12:00', 'break_end' => '13:00',
    ], range(0, 6))];
    Booking::factory()->create();

    $this->put('/admin/schedule/weekly', $week(true))->assertSessionHasNoErrors();
    expect(app(AvailabilityService::class)->day('2026-12-16')->opensAt)->toBe('09:00');
    $this->put('/admin/schedule/weekly', $week(false))->assertSessionHasErrors('conflicts');
});

it('saves settings and applies them', function () {
    $settings = [...app(ClinicSettings::class)->all(), 'booking_mode' => 'messenger', 'messenger_page' => 'alipandental', 'default_daily_max' => 20];
    $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();

    expect(app(AvailabilityService::class)->day('2026-12-15')->capacity)->toBe(20);
    $this->get('/')->assertInertia(fn ($page) => $page->where('clinic.booking_mode', 'messenger'));
});

it('rejects settings that would break booking', function (array $change, string $field) {
    $this->put('/admin/settings', [...app(ClinicSettings::class)->all(), ...$change])->assertSessionHasErrors($field);
})->with([
    [['booking_mode' => 'messenger', 'messenger_page' => ''], 'messenger_page'],
    [['slot_minutes' => 0], 'slot_minutes'],
    [['slot_capacity' => 0], 'slot_capacity'],
    [['booking_mode' => 'fax'], 'booking_mode'],
    [['map_embed_url' => 'javascript:alert(1)'], 'map_embed_url'],
    [['facebook_url' => 'javascript:alert(1)'], 'facebook_url'],
]);

it('accepts a full Messenger link and keeps only the page name', function (string $input) {
    $this->put('/admin/settings', [...app(ClinicSettings::class)->all(), 'messenger_page' => $input])->assertSessionHasNoErrors();
    expect(app(ClinicSettings::class)->string('messenger_page'))->toBe('alipan.dental');
})->with(['alipan.dental', '@alipan.dental', 'https://m.me/alipan.dental', 'https://www.facebook.com/alipan.dental/']);

it('manages services', function () {
    $this->post('/admin/services', ['name' => 'Sealants', 'duration_minutes' => 30, 'price_from' => 500, 'sort' => 1, 'is_active' => true])->assertSessionHasNoErrors();
    $service = Service::firstWhere('slug', 'sealants');
    $this->put("/admin/services/{$service->id}", ['name' => 'Sealants', 'duration_minutes' => 45, 'sort' => 1, 'is_active' => false])->assertSessionHasNoErrors();
    expect($service->fresh())->duration_minutes->toBe(45)->is_active->toBeFalse();
    $this->delete("/admin/services/{$service->id}");
    $this->assertModelMissing($service);
});

it('stores uploads as clean WebP files', function () {
    Storage::fake('public');
    $this->post('/admin/gallery', ['image' => UploadedFile::fake()->image('room.jpg', 3000, 2000), 'caption' => 'Chair'])->assertSessionHasNoErrors();

    $image = GalleryImage::sole();
    Storage::disk('public')->assertExists($image->path);
    [$width, , $type] = getimagesizefromstring(Storage::disk('public')->get($image->path));
    expect($type)->toBe(IMAGETYPE_WEBP)->and($width)->toBe(1600);

    $this->post('/admin/gallery', ['image' => UploadedFile::fake()->create('x.php', 10)])->assertSessionHasErrors('image');
    $this->delete("/admin/gallery/{$image->id}");
    Storage::disk('public')->assertMissing($image->path);
});

it('updates a doctor and their photo', function () {
    Storage::fake('public');
    $doctor = Doctor::firstWhere('short_name', 'Doc Feb');
    $this->post("/admin/doctors/{$doctor->id}", [
        '_method' => 'PUT', 'name' => 'Dr. Feb', 'short_name' => 'Doc Feb', 'working_days' => [4, 5], 'is_active' => true, 'sort' => 1,
        'photo' => UploadedFile::fake()->image('feb.png', 400, 500),
    ])->assertSessionHasNoErrors();

    expect($doctor->fresh()->photo_path)->not->toBeNull()
        ->and(app(AvailabilityService::class)->day('2026-12-15')->doctors)->toHaveCount(1);
});

it('keeps at least one admin', function () {
    $this->delete("/admin/users/{$this->admin->id}")->assertSessionHasErrors('user');
    $this->put("/admin/users/{$this->admin->id}", ['name' => 'A', 'email' => $this->admin->email, 'role' => 'staff'])->assertSessionHasErrors('role');

    $this->post('/admin/users', ['name' => 'New', 'email' => 'new@example.com', 'role' => 'staff', 'password' => 'long-enough-1'])->assertSessionHasNoErrors();
    $this->delete('/admin/users/'.User::firstWhere('email', 'new@example.com')->id)->assertSessionHasNoErrors();
});

it('shows patient history and saves notes', function () {
    $this->post('/admin/bookings', ['source' => 'phone', 'date' => '2026-12-15', 'time' => '10:00', 'name' => 'Ana Reyes', 'phone' => '09171234567', 'is_new_patient' => true]);
    $patient = Patient::sole();

    $this->get('/admin/patients?search=reyes')->assertInertia(fn ($page) => $page->has('patients.data', 1));
    $this->get("/admin/patients/{$patient->id}")->assertInertia(fn ($page) => $page->has('bookings', 1));
    $this->patch("/admin/patients/{$patient->id}", ['notes' => 'Allergic to penicillin']);
    expect($patient->fresh()->notes)->toBe('Allergic to penicillin');
});
