<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\AvailabilityCache;
use App\Services\AvailabilityService;
use App\Support\BookingRow;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __invoke(Request $request, AvailabilityService $availability, AvailabilityCache $presenter): Response
    {
        $data = $request->validate([
            'view' => ['nullable', 'in:day,week,month'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $view = $data['view'] ?? 'week';
        $date = CarbonImmutable::parse($data['date'] ?? today())->startOfDay();

        [$from, $to] = match ($view) {
            'day' => [$date, $date],
            'month' => [
                $date->startOfMonth()->startOfWeek(CarbonInterface::SUNDAY),
                $date->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY)->startOfDay(),
            ],
            default => [$date->startOfWeek(CarbonInterface::SUNDAY), $date->endOfWeek(CarbonInterface::SATURDAY)->startOfDay()],
        };

        return Inertia::render('Admin/Calendar', [
            'view' => $view,
            'date' => $date->toDateString(),
            'today' => today()->toDateString(),
            'days' => array_values(array_map(
                fn ($day) => [...$presenter->present($day), 'booked' => $day->booked, 'capacity' => $day->capacity],
                $availability->range($from, $to),
            )),
            'bookings' => Booking::with(['service', 'doctor'])->occupying()
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->orderBy('start_time')->orderBy('id')->get()->map(BookingRow::from(...)),
        ]);
    }
}
