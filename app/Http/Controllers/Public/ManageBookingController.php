<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\ClinicSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class ManageBookingController extends Controller
{
    public function show(Booking $booking, BookingService $bookings, ClinicSettings $settings): Response
    {
        return Inertia::render('Public/ManageBooking', [
            'booking' => [
                'reference' => $booking->reference,
                'date' => $booking->date->toDateString(),
                'time' => $booking->start_time,
                'end' => $booking->end_time,
                'status' => $booking->status->value,
                'statusLabel' => $booking->status->label(),
                'name' => $booking->patient_name,
                'service' => $booking->service?->name,
                'doctor' => $booking->doctor?->name,
            ],
            'canCancel' => $bookings->patientCanCancel($booking),
            'cutoffHours' => $settings->int('cancellation_cutoff_hours'),
            'cancelUrl' => $booking->cancelUrl(),
            'icsUrl' => $booking->icsUrl(),
            'googleUrl' => $booking->googleCalendarUrl(),
            'clinic' => Arr::only($settings->all(), ['phone_globe', 'phone_smart', 'address']),
        ])->withViewData(['private' => true]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'] ?? null;

        try {
            $bookings->cancelByPatient($booking, $reason);
        } catch (BookingException $e) {
            return redirect($booking->manageUrl())->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect($booking->manageUrl())->with('success', 'Your appointment is cancelled.');
    }

    public function calendar(Booking $booking, ClinicSettings $settings): HttpResponse
    {
        $escape = fn (string $text) => addcslashes($text, '\;,');
        $utc = fn (CarbonImmutable $time) => $time->utc()->format('Ymd\THis\Z');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Alipan Dental Clinic//Booking//EN',
            'BEGIN:VEVENT',
            "UID:{$booking->reference}@alipan-dental-clinic",
            'DTSTAMP:'.$utc(CarbonImmutable::now()),
            'DTSTART:'.$utc($booking->startsAt()),
            'DTEND:'.$utc($booking->endsAt()),
            'SUMMARY:'.$escape("Dental appointment, {$settings->string('clinic_name')}"),
            'DESCRIPTION:'.$escape("Reference {$booking->reference}. Please arrive 10 minutes early."),
            'LOCATION:'.$escape($settings->string('address')),
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="appointment.ics"',
        ]);
    }
}
