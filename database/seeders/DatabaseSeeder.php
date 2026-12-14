<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ClinicSeeder::class, December2026Seeder::class, AdminUserSeeder::class]);

        // Fake patients never belong on the live site.
        if (app()->environment('local')) {
            $this->call(DemoBookingSeeder::class);
        }
    }
}
