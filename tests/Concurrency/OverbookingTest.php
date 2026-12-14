<?php

use App\Enums\OverrideType;
use App\Models\Booking;
use App\Models\ScheduleOverride;
use Database\Seeders\ClinicSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/*
 * Separate PHP processes race for the last spot on a real MySQL/MariaDB server. SQLite has no
 * row locks, so it could not prove this.
 */

beforeEach(function () {
    $database = config('clinic.test_database');
    expect($database)->toEndWith('_test');

    config(['database.default' => 'mysql', 'database.connections.mysql.database' => $database]);
    DB::purge('mysql');

    $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
    $this->seed(ClinicSeeder::class);

    // Workers run on the real clock, so pick the next weekday the clinic is open.
    $this->date = today()->addDays(2)->isSunday() ? today()->addDays(3)->toDateString() : today()->addDays(2)->toDateString();
});

/** @return array<string, int> How many workers ended with each result. */
function race(string $date, array $times): array
{
    $dir = storage_path('framework/testing/race-'.bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($dir);

    $workers = collect($times)->map(function (string $time, int $id) use ($dir, $date) {
        $process = new Process(
            [PHP_BINARY, base_path('tests/Concurrency/worker.php'), $dir, (string) $id, $date, $time],
            base_path(),
            ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => config('clinic.test_database'), 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array'],
            timeout: 90,
        );
        $process->start();

        return $process;
    });

    $deadline = microtime(true) + 60;
    while (count(glob("{$dir}/ready-*")) < count($times) && microtime(true) < $deadline) {
        usleep(10_000);
    }
    touch("{$dir}/go");

    $results = $workers->map(function (Process $process) {
        $process->wait();

        return trim($process->getOutput().$process->getErrorOutput());
    });
    File::deleteDirectory($dir);

    return $results->countBy()->all();
}

it('gives the last spot in a slot to exactly one of eight simultaneous visitors', function () {
    Booking::factory()->create(['date' => $this->date, 'start_time' => '10:00']);

    foreach (range(1, 3) as $round) {
        expect(race($this->date, array_fill(0, 8, '10:00')))->toEqual(['booked' => 1, 'slot_full' => 7]);
        expect(Booking::occupying()->where('start_time', '10:00')->count())->toBe(2);
        Booking::latest('id')->first()->forceDelete();
    }
});

it('never passes the daily max when visitors pick different times', function () {
    ScheduleOverride::create(['date' => $this->date, 'type' => OverrideType::Regular, 'max_bookings' => 3]);

    $results = race($this->date, ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00']);

    expect($results)->toEqual(['booked' => 3, 'day_full' => 5])
        ->and(Booking::pluck('reference')->unique())->toHaveCount(3);
});
