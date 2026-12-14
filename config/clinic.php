<?php

use App\Services\Sms\NullSms;

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Clinic Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Successful online bookings allowed per hour, for each phone number and each connection.
    'bookings_per_hour' => 5,

    // Each driver implements App\Services\Sms\SmsChannel.
    'sms' => [
        'driver' => env('SMS_DRIVER', 'none'),
        'drivers' => ['none' => NullSms::class],
    ],

    // Wiped by tests/Concurrency. The name must end in _test.
    'test_database' => env('DB_TEST_DATABASE', 'db_clinic_test'),
];
