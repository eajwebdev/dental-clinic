<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Runs work while holding the daily_capacities row of each date, so two requests that touch the
 * same date can never both see the last spot as free.
 */
class DateLock
{
    /**
     * @template T
     *
     * @param  array<int, string>  $dates
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(array $dates, Closure $callback): mixed
    {
        $dates = array_unique(array_map(fn (string $date) => CarbonImmutable::parse($date)->toDateString(), $dates));
        // Always the same order, so two requests for the same pair of dates cannot deadlock.
        sort($dates);

        // Outside the transaction: a row must exist before it can be locked.
        DB::table('daily_capacities')->insertOrIgnore(array_map(fn (string $date) => ['date' => $date], $dates));

        return DB::transaction(function () use ($dates, $callback) {
            foreach ($dates as $date) {
                DB::table('daily_capacities')->where('date', $date)->lockForUpdate()->first();
            }

            return $callback();
        }, attempts: 3);
    }
}
