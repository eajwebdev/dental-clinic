<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Service;
use App\Models\WeeklyHour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Real clinic data. Safe to run again: it never overwrites what the admin has edited. */
class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Dr. Aimee V. Alipan', 'short_name' => 'Doc Aimee', 'title' => 'General Dentistry | Orthodontics'],
            ['name' => 'Doc Feb', 'short_name' => 'Doc Feb', 'title' => null],
        ] as $i => $doctor) {
            Doctor::firstOrCreate(
                ['short_name' => $doctor['short_name']],
                $doctor + ['working_days' => [1, 2, 3, 4, 5, 6], 'sort' => $i],
            );
        }

        foreach ([
            ['Consultation', 'A check-up and a clear plan for your teeth.', 30],
            ['Cleaning / Oral Prophylaxis', 'Removes plaque, tartar and stains.', 60],
            ['Fillings', 'Repairs cavities and small chips.', 60],
            ['Extraction', 'Removes a tooth that cannot be saved.', 60],
            ['Root Canal', 'Treats an infected tooth so you can keep it.', 90],
            ['Crowns / Bridges', 'Covers a damaged tooth or fills a gap.', 60],
            ['Dentures', 'Full or partial replacements for missing teeth.', 60],
            ['Braces / Orthodontics', 'Straightens teeth and corrects your bite.', 60],
            ['Whitening', 'Brightens stained or yellowed teeth.', 60],
        ] as $i => [$name, $description, $minutes]) {
            Service::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'duration_minutes' => $minutes, 'sort' => $i],
            );
        }

        // Sunday keeps its hours so a single Sunday can be opened as a half day.
        foreach (range(0, 6) as $weekday) {
            WeeklyHour::firstOrCreate(['weekday' => $weekday], [
                'is_open' => $weekday !== 0,
                'start' => '08:00',
                'end' => '17:00',
                'break_start' => '12:00',
                'break_end' => '13:00',
            ]);
        }
    }
}
