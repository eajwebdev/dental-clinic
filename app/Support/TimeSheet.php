<?php

namespace App\Support;

use App\Enums\AttendanceType;
use App\Models\AttendanceLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Turns clock-ins and clock-outs into one line per person per day. */
class TimeSheet
{
    /**
     * @param  Collection<int, AttendanceLog>  $logs  Valid logs, with employee loaded
     * @return list<array{date: string, employeeId: int, name: string, in: ?string, out: ?string, minutes: int, late: bool, open: bool, punches: list<array<string, mixed>>}>
     */
    public static function rows(Collection $logs, string $startTime, int $graceMinutes): array
    {
        return $logs->sortBy([['at', 'asc'], ['id', 'asc']])
            ->groupBy(fn (AttendanceLog $log) => $log->at->toDateString().'|'.$log->employee_id)
            ->map(function (Collection $day) use ($startTime, $graceMinutes) {
                /** @var AttendanceLog $first */
                $first = $day->first();
                $minutes = 0;
                $since = null;

                foreach ($day as $log) {
                    if ($log->type === AttendanceType::In) {
                        $since ??= $log->at;
                    } elseif ($since) {
                        $minutes += (int) $since->diffInMinutes($log->at, true);
                        $since = null;
                    }
                }

                $firstIn = $day->first(fn (AttendanceLog $log) => $log->type === AttendanceType::In)?->at;
                $lastOut = $day->last(fn (AttendanceLog $log) => $log->type === AttendanceType::Out)?->at;
                $deadline = CarbonImmutable::parse($first->at->toDateString().' '.$startTime)->addMinutes($graceMinutes);

                return [
                    'date' => $first->at->toDateString(),
                    'employeeId' => $first->employee_id,
                    'name' => $first->employee->name,
                    'in' => $firstIn?->format('g:i A'),
                    'out' => $lastOut?->format('g:i A'),
                    'minutes' => $minutes,
                    'late' => $firstIn !== null && $firstIn->greaterThan($deadline),
                    'open' => $since !== null,
                    'punches' => $day->map(fn (AttendanceLog $log) => self::punch($log))->values()->all(),
                ];
            })
            ->sortBy([['date', 'desc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    public static function punch(AttendanceLog $log): array
    {
        return [
            'id' => $log->id,
            'type' => $log->type->value,
            'time' => $log->at->format('g:i A'),
            'method' => $log->method,
            'match' => $log->match_distance === null ? null : (int) round(max(0, 1 - $log->match_distance) * 100),
            'distance' => $log->distance_meters,
            'photo' => $log->photo_path ? "/admin/attendance/{$log->id}/photo" : null,
            'note' => $log->note,
        ];
    }
}
