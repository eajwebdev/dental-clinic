<?php

namespace App\Http\Controllers\Public;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        // People never see this field, so only bots fill it in.
        if ($request->filled('website')) {
            $this->fail('booking', 'We could not save your booking. Please call the clinic instead.');
        }

        $new = $request->toNewBooking();
        $limits = ['booking-ip:'.$request->ip(), 'booking-phone:'.sha1($new->patientPhone)];

        foreach ($limits as $key) {
            if (RateLimiter::tooManyAttempts($key, config('clinic.bookings_per_hour'))) {
                $this->fail('booking', 'Too many bookings in a short time. Please try again in an hour or call the clinic.');
            }
        }

        if (! $request->boolean('confirm_duplicate') && $this->alreadyBooked($new->patientPhone, $new->date)) {
            // Counted, or anyone could try numbers to learn who has an appointment.
            RateLimiter::hit($limits[0], 3600);
            $this->fail('duplicate', 'This mobile number already has a booking on that date. Book another one anyway?');
        }

        try {
            $booking = $bookings->bookOnline($new);
        } catch (BookingException $e) {
            $this->fail('slot', $e->getMessage());
        }

        foreach ($limits as $key) {
            RateLimiter::hit($key, 3600);
        }

        return back()->with('booked', [
            'reference' => $booking->reference,
            'date' => $booking->date->toDateString(),
            'time' => $booking->start_time,
            'end' => $booking->end_time,
            'service' => $booking->service?->name,
            'confirmed' => $booking->status === BookingStatus::Confirmed,
            'emailed' => $booking->patient_email !== null,
            'manageUrl' => $booking->manageUrl(),
            'icsUrl' => $booking->icsUrl(),
            'googleUrl' => $booking->googleCalendarUrl(),
        ]);
    }

    private function alreadyBooked(string $phone, string $date): bool
    {
        return Booking::where('patient_phone', $phone)->where('date', $date)
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])->exists();
    }

    /** @throws ValidationException */
    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
