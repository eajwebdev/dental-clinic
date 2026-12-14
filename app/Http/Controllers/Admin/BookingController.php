<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StaffBookingRequest;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\ClinicSettings;
use App\Support\BookingRow;
use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('Admin/Bookings/Index', [
            'bookings' => $this->query($filters)->with(['service', 'doctor'])->paginate(25)->withQueryString()->through(BookingRow::from(...)),
            'filters' => (object) $filters,
            'services' => Service::orderBy('sort')->get(['id', 'name']),
            'doctors' => Doctor::orderBy('sort')->get(['id', 'short_name']),
        ]);
    }

    public function show(Booking $booking): Response
    {
        $booking->load(['service', 'doctor', 'activity.user', 'payments']);

        return Inertia::render('Admin/Bookings/Show', [
            'booking' => BookingRow::from($booking),
            'activity' => $booking->activity->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'changes' => $log->changes,
                'by' => $log->user->name ?? 'Patient or website',
                'at' => $log->created_at?->format('D, M j · g:i A'),
            ]),
            'doctors' => Doctor::active()->get(['id', 'short_name']),
            'payments' => $booking->payments->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method->label(),
                'reference' => $payment->reference,
                'at' => $payment->paid_at->format('D, M j · g:i A'),
                'voided' => $payment->voided_at !== null,
            ]),
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    /** For the "Add booking" dialog, which opens from several pages. */
    public function services(): JsonResponse
    {
        return response()->json(Service::active()->get(['id', 'name']));
    }

    public function store(StaffBookingRequest $request): RedirectResponse
    {
        $booking = $this->attempt(fn () => $this->bookings->bookByStaff(
            $request->toNewBooking(),
            BookingSource::from($request->validated('source')),
            $request->boolean('force'),
        ));

        return back()->with('success', "Booked {$booking->patient_name} for {$booking->whenLabel()}. Reference {$booking->reference}.");
    }

    public function status(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)->except(BookingStatus::Pending)],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);
        $status = BookingStatus::from($data['status']);

        $this->attempt(fn () => $status === BookingStatus::Cancelled
            ? $this->bookings->cancel($booking, $data['reason'] ?? null)
            : $this->bookings->changeStatus($booking, $status));

        return back()->with('success', "{$booking->reference} is now ".strtolower($status->label()).'.');
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'doctor_id' => ['sometimes', 'nullable', 'integer', 'exists:doctors,id'],
            'force' => ['boolean'],
        ]);
        $doctorId = array_key_exists('doctor_id', $data) ? $data['doctor_id'] : $booking->doctor_id;

        $this->attempt(fn () => $this->bookings->reschedule(
            $booking, $data['date'], $data['time'], $doctorId === null ? null : (int) $doctorId, $request->boolean('force'),
        ));

        return back()->with('success', "Moved to {$booking->whenLabel()}.");
    }

    public function notes(Request $request, Booking $booking): RedirectResponse
    {
        $booking->update($request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]));

        return back()->with('success', 'Notes saved.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->query($this->filters($request))->with(['service', 'doctor']);
        // Spreadsheets run cells that start with these characters as formulas.
        $safe = fn (?string $value) => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'{$value}" : (string) $value;

        return response()->streamDownload(function () use ($query, $safe) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Date', 'Time', 'Status', 'Source', 'Patient', 'Mobile', 'Email', 'New patient', 'Service', 'Doctor', 'Concern', 'Staff notes'], escape: '');

            foreach ($query->lazy() as $booking) {
                fputcsv($out, array_map($safe, [
                    $booking->reference,
                    $booking->date->toDateString(),
                    $booking->startsAt()->format('g:i A'),
                    $booking->status->label(),
                    $booking->source->label(),
                    $booking->patient_name,
                    $booking->patient_phone,
                    $booking->patient_email,
                    $booking->is_new_patient ? 'Yes' : 'No',
                    $booking->service?->name,
                    $booking->doctor?->name,
                    $booking->notes,
                    $booking->admin_notes,
                ]), escape: '');
            }
            fclose($out);
        }, 'alipan-bookings-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function slip(Booking $booking, ClinicSettings $settings): HttpResponse
    {
        return Pdf::loadView('pdf.slip', ['booking' => $booking->load(['service', 'doctor']), 'clinic' => $settings->all()])
            ->setPaper('a5')->stream("{$booking->reference}.pdf");
    }

    public function daily(Request $request, AvailabilityService $availability, ClinicSettings $settings): HttpResponse
    {
        $date = $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];
        $bookings = Booking::with(['service', 'doctor'])->occupying()->where('date', $date)->orderBy('start_time')->orderBy('id')->get();

        return Pdf::loadView('pdf.daily', ['day' => $availability->day($date), 'bookings' => $bookings, 'clinic' => $settings->all()])
            ->setPaper('a4')->stream("schedule-{$date}.pdf");
    }

    /**
     * Turns a refused booking into a form error. "can_force" tells the page to offer an override.
     *
     * @template T
     *
     * @param  Closure(): T  $action
     * @return T
     */
    private function attempt(Closure $action): mixed
    {
        try {
            return $action();
        } catch (BookingException $e) {
            throw ValidationException::withMessages([
                'booking' => $e->getMessage(),
                ...($e->failure->canBeForced() ? ['can_force' => 'yes'] : []),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return array_filter($request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'source' => ['nullable', Rule::enum(BookingSource::class)],
            'doctor' => ['nullable', 'integer'],
            'service' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]), filled(...));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Booking>
     */
    private function query(array $filters): Builder
    {
        return Booking::query()
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                // "!" as the escape character behaves the same on MySQL and SQLite.
                $like = fn (string $text) => '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%';
                $digits = (string) preg_replace('/\D/', '', $search);

                $query->where(function (Builder $q) use ($search, $digits, $like) {
                    $q->whereRaw("patient_name like ? escape '!'", [$like($search)])
                        ->orWhereRaw("reference like ? escape '!'", [$like($search)])
                        ->when(strlen($digits) >= 4, fn (Builder $q) => $q->orWhere('patient_phone', 'like', "%{$digits}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $value) => $q->where('status', $value))
            ->when($filters['source'] ?? null, fn (Builder $q, $value) => $q->where('source', $value))
            ->when($filters['doctor'] ?? null, fn (Builder $q, $value) => $q->where('doctor_id', $value))
            ->when($filters['service'] ?? null, fn (Builder $q, $value) => $q->where('service_id', $value))
            ->when($filters['from'] ?? null, fn (Builder $q, $value) => $q->where('date', '>=', $value))
            ->when($filters['to'] ?? null, fn (Builder $q, $value) => $q->where('date', '<=', $value))
            ->orderByDesc('date')->orderBy('start_time')->orderBy('id');
    }
}
