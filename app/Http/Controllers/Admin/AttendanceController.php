<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceType;
use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Employee;
use App\Services\AttendanceService;
use App\Services\ClinicSettings;
use App\Services\FaceMatcher;
use App\Support\TimeSheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance, private readonly ClinicSettings $settings) {}

    /** The time clock. Any logged-in account can open it, usually on a tablet at the front desk. */
    public function clock(): Response
    {
        $today = today();

        return Inertia::render('Admin/Attendance/Clock', [
            'requireLocation' => $this->settings->bool('attendance_require_location'),
            'enrolled' => Employee::active()->whereNotNull('face_enrolled_at')->count(),
            'today' => AttendanceLog::valid()->with('employee')->whereBetween('at', [$today, $today->endOfDay()])
                ->latest('at')->latest('id')->limit(30)->get()
                ->map(fn (AttendanceLog $log) => ['id' => $log->id, 'name' => $log->employee->name, 'type' => $log->type->value, 'time' => $log->at->format('g:i A')]),
        ]);
    }

    public function punch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:'.FaceMatcher::LENGTH],
            'descriptor.*' => ['required', 'numeric', 'between:-2,2'],
            // About 60 KB for a 480 px JPEG; the cap leaves room for a sharper camera.
            'photo' => ['required', 'string', 'starts_with:data:image/jpeg;base64,', 'max:700000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ], ['photo.*' => 'The camera photo is missing. Try again.']);

        $location = isset($data['latitude'], $data['longitude'])
            ? ['latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude'], 'accuracy' => (float) ($data['accuracy'] ?? 0)]
            : null;
        $log = $this->attendance->punch(array_map(floatval(...), $data['descriptor']), $data['photo'], $location);
        $first = strtok($log->employee->name, ' ');
        $message = $log->type === AttendanceType::In
            ? "Hi {$first}, you are clocked in at {$log->at->format('g:i A')}."
            : "Bye {$first}, you are clocked out at {$log->at->format('g:i A')}.";

        return back()->with('success', $message);
    }

    /** The time sheet. Admins only. */
    public function index(Request $request): Response
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'employee' => ['nullable', 'integer'],
        ]);
        $month = isset($data['month']) ? CarbonImmutable::parse("{$data['month']}-01") : today()->startOfMonth();
        $logs = AttendanceLog::valid()->with('employee')->whereBetween('at', [$month, $month->endOfMonth()])
            ->when($data['employee'] ?? null, fn ($query, $id) => $query->where('employee_id', $id))
            ->get();
        $rows = TimeSheet::rows($logs, $this->settings->string('attendance_start_time'), $this->settings->int('attendance_grace_minutes'));
        $employees = Employee::orderBy('name')->get(['id', 'name', 'is_active']);

        return Inertia::render('Admin/Attendance/Index', [
            'month' => $month->format('Y-m'),
            'previous' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'employee' => isset($data['employee']) ? (int) $data['employee'] : null,
            'employees' => $employees,
            'rows' => $rows,
            'summary' => collect($rows)->groupBy('employeeId')->map(fn ($days, $id) => [
                'employeeId' => $id,
                'name' => $days[0]['name'],
                'days' => $days->count(),
                'minutes' => $days->sum('minutes'),
                'late' => $days->where('late', true)->count(),
                'open' => $days->where('open', true)->count(),
            ])->sortBy('name')->values(),
            'startTime' => $this->settings->string('attendance_start_time'),
            'voided' => AttendanceLog::whereNotNull('voided_at')->whereBetween('at', [$month, $month->endOfMonth()])->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', Rule::exists('employees', 'id')],
            'type' => ['required', Rule::enum(AttendanceType::class)],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'note' => ['required', 'string', 'max:200'],
        ], ['note.required' => 'Say why, for example "Forgot to clock out".']);

        $at = CarbonImmutable::parse("{$data['date']} {$data['time']}");
        $employee = Employee::findOrFail($data['employee_id']);
        $this->attendance->manual($employee, AttendanceType::from($data['type']), $at, $data['note']);

        return back()->with('success', "Added a {$data['type']} time for {$employee->name}.");
    }

    public function void(AttendanceLog $log): RedirectResponse
    {
        AttendanceLog::valid()->whereKey($log->id)->update(['voided_at' => now()]);

        return back()->with('success', 'Time removed from the time sheet. It stays on record.');
    }

    public function photo(AttendanceLog $log): StreamedResponse
    {
        abort_unless($log->photo_path && Storage::disk('local')->exists($log->photo_path), 404);

        return Storage::disk('local')->response($log->photo_path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }
}
