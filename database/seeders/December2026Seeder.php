<?php

namespace Database\Seeders;

use App\Enums\OverrideType;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use Illuminate\Database\Seeder;

/** The clinic's posted "December 2026 Clinic Schedule". */
class December2026Seeder extends Seeder
{
    public function run(): void
    {
        $aimee = Doctor::where('short_name', 'Doc Aimee')->firstOrFail();
        $feb = Doctor::where('short_name', 'Doc Feb')->firstOrFail();

        $days = [
            4 => [OverrideType::MorningOnly, $aimee, 'Doc Aimee, morning only'],
            7 => [OverrideType::AfternoonOnly, $aimee, 'Doc Aimee, afternoon only'],
            13 => [OverrideType::MorningOnly, $aimee, 'Doc Aimee, morning only'],
            14 => [OverrideType::AfternoonOnly, $aimee, 'Doc Aimee, afternoon only'],
            24 => [OverrideType::Closed, null, 'Christmas Eve'],
            25 => [OverrideType::Closed, null, 'Christmas Day'],
            26 => [OverrideType::Closed, null, 'Christmas holiday'],
            31 => [OverrideType::Closed, null, "New Year's Eve"],
        ];

        foreach ([17, 18, 19, 21, 22, 23, 28, 29, 30] as $day) {
            $days[$day] = [OverrideType::Regular, $feb, 'Doc Feb only today'];
        }

        foreach ($days as $day => [$type, $doctor, $note]) {
            $override = ScheduleOverride::firstOrCreate(
                ['date' => sprintf('2026-12-%02d', $day)],
                ['type' => $type, 'note' => $note],
            );

            if ($override->wasRecentlyCreated && $doctor) {
                $override->doctors()->attach($doctor);
            }
        }
    }
}
