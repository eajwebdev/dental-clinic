<?php

/*
 * One simulated visitor. Boots the app, waits for the start signal so that every process
 * books at the same moment, then prints "booked" or the failure reason.
 */

use App\Data\NewBooking;
use App\Exceptions\BookingException;
use App\Services\BookingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $dir, $id, $date, $time] = $argv;

if (! str_ends_with(DB::getDatabaseName(), '_test')) {
    exit('refusing to run outside the test database');
}

DB::connection()->getPdo();
touch("{$dir}/ready-{$id}");

$deadline = microtime(true) + 60;
while (! file_exists("{$dir}/go")) {
    if (microtime(true) > $deadline) {
        exit('timed out');
    }
    usleep(500);
    clearstatcache();
}

try {
    $app->make(BookingService::class)->bookOnline(new NewBooking($date, $time, "Racer {$id}", sprintf('0917000%04d', $id)));
    echo 'booked';
} catch (BookingException $e) {
    echo $e->failure->value;
}
