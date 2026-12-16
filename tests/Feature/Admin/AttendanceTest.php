<?php

use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\ClinicSettings;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/** A made-up face fingerprint. The same seed gives the same face; noise is a new photo of it. */
function face(int $seed, float $noise = 0.0): array
{
    mt_srand($seed);
    $base = array_map(fn () => mt_rand(-1000, 1000) / 10000, range(1, 128));
    mt_srand($seed * 7919 + (int) ($noise * 1000));

    return array_map(fn (float $value) => round($value + mt_rand(-1000, 1000) / 1000 * $noise, 6), $base);
}

function snapshot(): string
{
    $image = imagecreatetruecolor(40, 30);
    ob_start();
    imagejpeg($image);

    return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
}

function enrolled(string $name, int $seed): Employee
{
    return Employee::create([
        'name' => $name,
        'face_descriptors' => [face($seed), face($seed, 0.005), face($seed, 0.008)],
        'face_enrolled_at' => now(),
    ]);
}

function clock(array $overrides = [])
{
    return test()->post('/admin/clock', $overrides + ['descriptor' => face(1, 0.01), 'photo' => snapshot()]);
}

beforeEach(function () {
    openClinic('2026-12-15 07:55');
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
    $this->ana = enrolled('Ana Cruz', 1);
    enrolled('Ben Reyes', 2);
});

it('clocks the matching person in, then out, and works out the hours', function () {
    clock()->assertSessionHasNoErrors()->assertSessionHas('success', 'Hi Ana, you are clocked in at 7:55 AM.');
    $this->travelTo('2026-12-15 17:05');
    clock()->assertSessionHas('success', 'Bye Ana, you are clocked out at 5:05 PM.');

    expect(AttendanceLog::pluck('type')->map->value->all())->toBe(['in', 'out']);
    $log = AttendanceLog::first();
    expect($log)->employee_id->toBe($this->ana->id)->method->toBe('face')->match_distance->toBeLessThan(0.5);
    Storage::disk('local')->assertExists($log->photo_path);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/attendance?month=2026-12')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('rows.0.name', 'Ana Cruz')->where('rows.0.in', '7:55 AM')->where('rows.0.out', '5:05 PM')
        ->where('rows.0.minutes', 550)->where('rows.0.late', false)->where('summary.0.days', 1));
});

it('refuses a face that is not registered', function () {
    clock(['descriptor' => face(99)])->assertSessionHasErrors(['face' => 'Face not recognized. Face the camera in good light and try again.']);
    expect(AttendanceLog::count())->toBe(0);
    Storage::disk('local')->assertDirectoryEmpty('/');
});

it('refuses when two registered people look too alike', function () {
    Employee::create(['name' => 'Twin', 'face_descriptors' => [face(1, 0.012)], 'face_enrolled_at' => now()]);
    clock()->assertSessionHasErrors('face');
});

it('ignores a second scan within a minute', function () {
    clock();
    $this->travel(30)->seconds();
    clock()->assertSessionHasErrors(['face' => 'Ana was already clocked in at 7:55 AM.']);
    expect(AttendanceLog::count())->toBe(1);
});

it('does not match people who left', function () {
    $this->ana->update(['is_active' => false]);
    clock()->assertSessionHasErrors('face');
});

it('marks a late arrival using the start time and grace period', function () {
    $this->travelTo('2026-12-15 08:16');
    clock();
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/attendance')->assertInertia(fn (AssertableInertia $page) => $page->where('rows.0.late', true)->where('rows.0.open', true));
});

describe('location', function () {
    beforeEach(fn () => app(ClinicSettings::class)->update([
        'attendance_require_location' => true,
        'attendance_latitude' => 9.7375,
        'attendance_longitude' => 122.8970,
        'attendance_radius_meters' => 150,
    ]));

    it('accepts a scan at the clinic and stores the distance', function () {
        clock(['latitude' => 9.7380, 'longitude' => 122.8972, 'accuracy' => 12])->assertSessionHasNoErrors();
        expect(AttendanceLog::sole())->distance_meters->toBeLessThan(80)->accuracy_meters->toBe(12);
    });

    it('refuses a scan from too far away', function () {
        clock(['latitude' => 9.7600, 'longitude' => 122.8970])->assertSessionHasErrors('location');
        expect(AttendanceLog::count())->toBe(0);
    });

    it('refuses a scan without a location', function () {
        clock()->assertSessionHasErrors(['location' => 'Allow location access to clock in.']);
    });

    it('needs the clinic location before it can be required', function () {
        $this->actingAs(User::factory()->admin()->create());
        $settings = app(ClinicSettings::class)->all();
        $this->put('/admin/settings', ['attendance_latitude' => null, 'attendance_longitude' => null] + $settings)
            ->assertSessionHasErrors('attendance_latitude');
        $this->put('/admin/settings', ['attendance_require_location' => false, 'attendance_latitude' => null] + $settings)
            ->assertSessionHasNoErrors();
    });
});

it('checks what the camera sends', function (array $bad, string $field) {
    clock($bad)->assertSessionHasErrors($field);
})->with([
    [['descriptor' => array_fill(0, 12, 0.1)], 'descriptor'],
    [['descriptor' => [...array_fill(0, 127, 0.1), 'x']], 'descriptor.127'],
    [['photo' => 'data:image/png;base64,AAAA'], 'photo'],
    [['latitude' => 9.7], 'longitude'],
]);

it('lets staff use the clock but keeps the time sheet for admins', function () {
    $this->get('/admin/clock')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('enrolled', 2));
    foreach (['attendance', 'employees'] as $page) {
        $this->get("/admin/{$page}")->assertForbidden();
    }
    clock();
    $this->get('/admin/attendance/'.AttendanceLog::sole()->id.'/photo')->assertForbidden();
});

it('lets admins add a forgotten time and void a wrong one', function () {
    $this->actingAs(User::factory()->admin()->create());
    clock();
    $this->post('/admin/attendance', ['employee_id' => $this->ana->id, 'type' => 'out', 'date' => '2026-12-15', 'time' => '12:00', 'note' => 'Forgot'])
        ->assertSessionHasNoErrors();
    $this->post('/admin/attendance', ['employee_id' => $this->ana->id, 'type' => 'out', 'date' => '2026-12-15', 'time' => '12:00'])
        ->assertSessionHasErrors('note');
    $this->get('/admin/attendance')->assertInertia(fn (AssertableInertia $page) => $page->where('rows.0.minutes', 245));

    $manual = AttendanceLog::where('method', 'manual')->sole();
    $this->patch("/admin/attendance/{$manual->id}/void")->assertSessionHasNoErrors();
    $this->get('/admin/attendance')->assertInertia(fn (AssertableInertia $page) => $page->where('rows.0.minutes', 0)->where('voided', 1));
    $this->get('/admin/attendance/'.AttendanceLog::where('method', 'face')->sole()->id.'/photo')->assertOk();
});

describe('registering faces', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    it('saves the face samples and a photo', function () {
        $carla = Employee::create(['name' => 'Carla Diaz']);
        $this->put("/admin/employees/{$carla->id}/face", ['descriptors' => [face(3), face(3, 0.01), face(3, 0.02)], 'photo' => snapshot()])
            ->assertSessionHasNoErrors();

        expect($carla->fresh())->hasFace()->toBeTrue()->face_enrolled_at->not->toBeNull();
        $this->get("/admin/employees/{$carla->id}/photo")->assertOk();
        $this->post('/admin/clock', ['descriptor' => face(3, 0.01), 'photo' => snapshot()])->assertSessionHas('success', 'Hi Carla, you are clocked in at 7:55 AM.');
    });

    it('refuses a face already registered to someone else', function () {
        $carla = Employee::create(['name' => 'Carla Diaz']);
        $this->put("/admin/employees/{$carla->id}/face", ['descriptors' => [face(1), face(1), face(1)], 'photo' => snapshot()])
            ->assertSessionHasErrors(['face' => 'This face looks like Ana Cruz, who is already registered.']);
    });

    it('needs at least three samples', function () {
        $this->put("/admin/employees/{$this->ana->id}/face", ['descriptors' => [face(1)], 'photo' => snapshot()])->assertSessionHasErrors('descriptors');
    });

    it('deletes face data on request', function () {
        $this->delete("/admin/employees/{$this->ana->id}/face")->assertSessionHasNoErrors();
        expect($this->ana->fresh()->hasFace())->toBeFalse();
    });

    it('never sends face fingerprints to the browser', function () {
        $this->get('/admin/employees')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('employees', 2)->missing('employees.0.face_descriptors'));
    });
});
