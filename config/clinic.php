<?php

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Clinic Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Wiped by tests/Concurrency. The name must end in _test.
    'test_database' => env('DB_TEST_DATABASE', 'db_clinic_test'),
];
