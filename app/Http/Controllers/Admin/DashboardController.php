<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\AvailabilityCache;
use App\Services\AvailabilityService;
use App\Support\BookingRow;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(AvailabilityService $availability, AvailabilityCache $presenter): Response
    {
        $today = today();
        $days = $availability->range($today, $today->addDays(6));
        $day = $days[$today->toDateString()];
        $week = [
            $today->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
            $today->endOfWeek(CarbonInterface::SUNDAY)->toDateString(),
        ];

        return Inertia::render('Admin/Dashboard', [
            'counts' => [
                'today' => $day->booked,
                'week' => Booking::occupying()->whereBetween('date', $week)->count(),
                'pending' => Booking::where('status', BookingStatus::Pending)->where('date', '>=', $today->toDateString())->count(),
            ],
            'salesToday' => Gate::allows('manage-clinic')
                ? (int) Payment::valid()->whereBetween('paid_at', [$today, $today->endOfDay()])->sum('amount')
                : null,
            'capacity' => ['booked' => $day->booked, 'max' => $day->capacity],
            'todayBookings' => Booking::with(['service', 'doctor'])->occupying()->where('date', $today->toDateString())
                ->orderBy('start_time')->orderBy('id')->get()->map(BookingRow::from(...)),
            'pendingBookings' => Booking::with(['service', 'doctor'])->where('status', BookingStatus::Pending)
                ->where('date', '>=', $today->toDateString())->orderBy('date')->orderBy('start_time')->limit(8)->get()->map(BookingRow::from(...)),
            'nextDays' => array_values(array_map(
                fn ($d) => [...$presenter->present($d), 'booked' => $d->booked, 'capacity' => $d->capacity], $days,
            )),
        ]);
    }
}
