<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('clinic.admin.email');
        $password = config('clinic.admin.password');

        if (! $email || ! $password) {
            $this->command->warn('Admin user skipped: set ADMIN_EMAIL and ADMIN_PASSWORD in .env, then seed again.');

            return;
        }

        // Never resets the password of an account that already exists.
        User::firstOrCreate(
            ['email' => $email],
            ['name' => config('clinic.admin.name'), 'password' => $password, 'role' => UserRole::Admin],
        );
    }
}
