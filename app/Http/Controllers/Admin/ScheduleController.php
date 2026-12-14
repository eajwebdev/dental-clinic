<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OverrideType;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Models\WeeklyHour;
use App\Services\AvailabilityCache;
use App\Services\AvailabilityService;
use App\Services\ClinicSettings;
use App\Services\ScheduleEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(Request $request, AvailabilityService $availability, AvailabilityCache $presenter, ClinicSettings $settings): Response
    {
        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? today()->format('Y-m');

        return Inertia::render('Admin/Schedule', [
            'month' => $month,
            'today' => today()->toDateString(),
            'days' => array_values(array_map(
                fn ($day) => [...$presenter->present($day), 'booked' => $day->booked, 'capacity' => $day->capacity],
                $availability->month($month),
            )),
            'overrides' => ScheduleOverride::with('doctors')->where('date', 'like', "{$month}-%")->get()->map(fn (ScheduleOverride $o) => [
                'date' => $o->date->toDateString(),
                'type' => $o->type->value,
                'start' => $o->start,
                'end' => $o->end,
                'max_bookings' => $o->max_bookings,
                'note' => $o->note,
                'doctor_ids' => $o->doctors->pluck('id'),
            ]),
            'weekly' => WeeklyHour::orderBy('weekday')->get(['weekday', 'is_open', 'start', 'end', 'break_start', 'break_end']),
            'doctors' => Doctor::active()->get(['id', 'short_name']),
            'contact' => ['globe' => $settings->string('phone_globe'), 'smart' => $settings->string('phone_smart')],
        ]);
    }

    public function saveWeek(Request $request, ScheduleEditor $editor): RedirectResponse
    {
        $data = $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.weekday' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.is_open' => ['required', 'boolean'],
            'hours.*.start' => ['required', 'date_format:H:i'],
            'hours.*.end' => ['required', 'date_format:H:i', 'after:hours.*.start'],
            'hours.*.break_start' => ['nullable', 'date_format:H:i', 'required_with:hours.*.break_end', 'after:hours.*.start'],
            'hours.*.break_end' => ['nullable', 'date_format:H:i', 'required_with:hours.*.break_start', 'after:hours.*.break_start', 'before:hours.*.end'],
            'confirm' => ['boolean'],
        ], [
            'hours.*.end.after' => 'Closing time must be after opening time.',
            'hours.*.break_start.*' => 'The break must start after opening and have an end time.',
            'hours.*.break_end.*' => 'The break must end after it starts and before closing.',
        ]);
        $editor->saveWeek($data['hours'], $request->boolean('confirm'));

        return back()->with('success', 'Weekly hours saved.');
    }

    public function saveDates(Request $request, ScheduleEditor $editor): RedirectResponse
    {
        $data = $request->validate([
            ...$this->dateRules(),
            'type' => ['required', Rule::enum(OverrideType::class)],
            'start' => ['nullable', 'required_if:type,custom_hours', 'date_format:H:i'],
            'end' => ['nullable', 'required_if:type,custom_hours', 'date_format:H:i', 'after:start'],
            'max_bookings' => ['nullable', 'integer', 'between:1,500'],
            'note' => ['nullable', 'string', 'max:150'],
            'doctor_ids' => ['array'],
            'doctor_ids.*' => ['integer', 'exists:doctors,id'],
        ], ['end.after' => 'Closing time must be after opening time.']);
        $editor->saveDates($data['dates'], $data, $data['doctor_ids'] ?? [], $request->boolean('confirm'));

        return back()->with('success', $this->summary($data['dates'], 'updated'));
    }

    public function resetDates(Request $request, ScheduleEditor $editor): RedirectResponse
    {
        $dates = $request->validate($this->dateRules())['dates'];
        $editor->resetDates($dates, $request->boolean('confirm'));

        return back()->with('success', $this->summary($dates, 'back to regular hours'));
    }

    /** @return array<string, list<string>> */
    private function dateRules(): array
    {
        return [
            'dates' => ['required', 'array', 'max:62'],
            'dates.*' => ['date_format:Y-m-d', 'distinct', 'after_or_equal:today'],
            'confirm' => ['boolean'],
        ];
    }

    /** @param list<string> $dates */
    private function summary(array $dates, string $what): string
    {
        return count($dates) === 1 ? "1 day {$what}." : count($dates)." days {$what}.";
    }
}
