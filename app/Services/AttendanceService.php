<?php

namespace App\Services;

use App\Enums\AttendanceType;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Support\ImageStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttendanceService
{
    /** A second scan this soon after the first is a double tap, not a clock-out. */
    public const COOLDOWN_SECONDS = 60;

    public function __construct(private readonly ClinicSettings $settings, private readonly FaceMatcher $matcher) {}

    /**
     * Clocks the matching employee in, or out if they are already in today.
     *
     * @param  list<float>  $descriptor
     * @param  array{latitude: float, longitude: float, accuracy: float}|null  $location
     *
     * @throws ValidationException
     */
    public function punch(array $descriptor, string $photo, ?array $location): AttendanceLog
    {
        $distanceFromClinic = $this->checkLocation($location);
        $match = $this->matcher->closest($descriptor, Employee::active()->get());

        if ($match === null) {
            throw ValidationException::withMessages(['face' => 'No faces are registered yet. An admin can add them on the Employees page.']);
        }

        if ($match['distance'] > $this->settings->float('attendance_face_threshold')) {
            throw ValidationException::withMessages(['face' => 'Face not recognized. Face the camera in good light and try again.']);
        }

        if ($match['runnerUp'] !== null && $match['runnerUp'] - $match['distance'] < FaceMatcher::AMBIGUOUS_GAP) {
            throw ValidationException::withMessages(['face' => 'Not sure who this is. Move closer to the camera and try again.']);
        }

        return $this->record($match['employee'], function (AttendanceType $type) use ($match, $photo, $location, $distanceFromClinic) {
            try {
                $path = ImageStore::putSnapshot($photo, 'attendance');
            } catch (RuntimeException) {
                throw ValidationException::withMessages(['face' => 'The photo could not be read. Try again.']);
            }

            return [
                'type' => $type,
                'method' => 'face',
                'match_distance' => round($match['distance'], 4),
                'latitude' => $location['latitude'] ?? null,
                'longitude' => $location['longitude'] ?? null,
                'accuracy_meters' => isset($location['accuracy']) ? (int) round($location['accuracy']) : null,
                'distance_meters' => $distanceFromClinic,
                'photo_path' => $path,
            ];
        });
    }

    /** An admin's entry for someone who forgot to clock in or out. */
    public function manual(Employee $employee, AttendanceType $type, CarbonImmutable $at, string $note): AttendanceLog
    {
        return AttendanceLog::create([
            'employee_id' => $employee->id,
            'type' => $type,
            'at' => $at,
            'method' => 'manual',
            'note' => $note,
            'recorded_by' => Auth::id(),
        ]);
    }

    /**
     * @param  callable(AttendanceType): array<string, mixed>  $details
     *
     * @throws ValidationException
     */
    private function record(Employee $employee, callable $details): AttendanceLog
    {
        return DB::transaction(function () use ($employee, $details) {
            // The lock makes two quick scans of the same person wait for each other.
            Employee::lockForUpdate()->findOrFail($employee->id);
            $now = now();
            $last = AttendanceLog::valid()->where('employee_id', $employee->id)->where('at', '>=', $now->startOfDay())
                ->latest('at')->latest('id')->first();

            if ($last && $last->at->diffInSeconds($now, true) < self::COOLDOWN_SECONDS) {
                $first = strtok($employee->name, ' ');
                throw ValidationException::withMessages([
                    'face' => "{$first} was already clocked ".$last->type->value.' at '.$last->at->format('g:i A').'.',
                ]);
            }

            $type = $last?->type === AttendanceType::In ? AttendanceType::Out : AttendanceType::In;

            return AttendanceLog::create([
                'employee_id' => $employee->id,
                'at' => $now,
                'recorded_by' => Auth::id(),
                ...$details($type),
            ])->setRelation('employee', $employee);
        });
    }

    /**
     * @param  array{latitude: float, longitude: float, accuracy: float}|null  $location
     *
     * @throws ValidationException
     */
    private function checkLocation(?array $location): ?int
    {
        $clinicLat = $this->settings->float('attendance_latitude');
        $clinicLng = $this->settings->float('attendance_longitude');
        $distance = $location && $clinicLat !== null && $clinicLng !== null
            ? (int) round(FaceMatcher::metres($clinicLat, $clinicLng, $location['latitude'], $location['longitude']))
            : null;

        if (! $this->settings->bool('attendance_require_location')) {
            return $distance;
        }

        if ($clinicLat === null || $clinicLng === null) {
            throw ValidationException::withMessages(['location' => 'The clinic location is not set. An admin can set it in Settings.']);
        }

        if ($location === null || $distance === null) {
            throw ValidationException::withMessages(['location' => 'Allow location access to clock in.']);
        }

        $radius = $this->settings->int('attendance_radius_meters');
        if ($distance > $radius) {
            throw ValidationException::withMessages([
                'location' => 'You seem to be '.number_format($distance)." m from the clinic. Clock in within {$radius} m.",
            ]);
        }

        return $distance;
    }
}
