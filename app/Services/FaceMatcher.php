<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Collection;

/**
 * Compares the face fingerprint the browser sends with the enrolled ones.
 * Matching happens here, not in the browser, so the enrolled fingerprints never leave the server.
 */
class FaceMatcher
{
    /** Two people this close are too alike to tell apart from one photo. */
    public const AMBIGUOUS_GAP = 0.06;

    public const LENGTH = 128;

    /**
     * @param  list<float>  $descriptor
     * @param  Collection<int, Employee>  $employees
     * @return array{employee: Employee, distance: float, runnerUp: ?float}|null
     */
    public function closest(array $descriptor, Collection $employees): ?array
    {
        $scored = $employees
            ->filter(fn (Employee $employee) => $employee->hasFace())
            ->map(fn (Employee $employee) => [
                'employee' => $employee,
                'distance' => min(array_map(fn (array $sample) => self::distance($descriptor, $sample), $employee->face_descriptors)),
            ])
            ->sortBy('distance')
            ->values();

        if ($scored->isEmpty()) {
            return null;
        }

        return [...$scored[0], 'runnerUp' => $scored[1]['distance'] ?? null];
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function distance(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $i => $value) {
            $sum += ($value - ($b[$i] ?? 0.0)) ** 2;
        }

        return sqrt($sum);
    }

    /** Metres between two points on the Earth's surface. */
    public static function metres(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $rad = M_PI / 180;
        $a = sin(($lat2 - $lat1) * $rad / 2) ** 2 + cos($lat1 * $rad) * cos($lat2 * $rad) * sin(($lng2 - $lng1) * $rad / 2) ** 2;

        return 6_371_000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
