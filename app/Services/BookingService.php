<?php

namespace App\Services;

use App\Data\DayAvailability;
use App\Data\NewBooking;
use App\Data\TimeSlot;
use App\Enums\BookingEvent;
use App\Enums\BookingFailure;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly ClinicSettings $settings,
        private readonly BookingNotifier $notifier,
        private readonly DateLock $lock,
    ) {}

    /** @throws BookingException */
    public function bookOnline(NewBooking $new): Booking
    {
        if (! $this->settings->bookingMode()->allowsOnline()) {
            throw new BookingException(BookingFailure::OnlineDisabled);
        }

        $status = $this->settings->bool('require_confirmation') ? BookingStatus::Pending : BookingStatus::Confirmed;

        $booking = $this->lock->run([$new->date], function () use ($new, $status) {
            $day = $this->availability->lockedDay($new->date);
            $this->assertInWindow($day);
            $this->assertFits($day, $new->time, $new->doctorId);

            if (! $day->slot($new->time)?->inTime) {
                throw new BookingException(BookingFailure::TooSoon);
            }

            return $this->store($new, $day, BookingSource::Online, $status);
        });

        $this->notifier->patient($booking, $status === BookingStatus::Confirmed ? BookingEvent::Confirmed : BookingEvent::Received);
        $this->notifier->clinic($booking);

        return $booking;
    }

    /**
     * Staff can book any scheduled time from today on, whatever the booking mode. Going over
     * a limit needs $force, which the admin panel sends only after a warning.
     *
     * @throws BookingException
     */
    public function bookByStaff(NewBooking $new, BookingSource $source, bool $force = false): Booking
    {
        $booking = $this->lock->run([$new->date], function () use ($new, $source, $force) {
            $day = $this->availability->lockedDay($new->date);

            if ($day->date < CarbonImmutable::today()) {
                throw new BookingException(BookingFailure::OutOfWindow);
            }

            $this->assertFits($day, $new->time, $new->doctorId, $force);

            return $this->store($new, $day, $source, BookingStatus::Confirmed, $force);
        });

        $this->notifier->patient($booking, BookingEvent::Confirmed);

        return $booking;
    }

    public function patientCanCancel(Booking $booking): bool
    {
        return $booking->status->isActive()
            && now() <= $booking->startsAt()->subHours($this->settings->int('cancellation_cutoff_hours'));
    }

    /** @throws BookingException */
    public function cancelByPatient(Booking $booking, ?string $reason): void
    {
        if ($booking->status->isActive() && ! $this->patientCanCancel($booking)) {
            throw new BookingException(BookingFailure::TooLateToCancel);
        }

        $this->cancel($booking, $reason);
    }

    /** @throws BookingException */
    public function cancel(Booking $booking, ?string $reason): void
    {
        DB::transaction(function () use ($booking, $reason) {
            $current = Booking::lockForUpdate()->findOrFail($booking->id);

            if (! $current->status->isActive()) {
                throw new BookingException(BookingFailure::NotActive);
            }

            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_reason' => $reason]);
            $this->log($booking, 'cancelled', ['from' => $current->status->value]);
        });

        $this->notifier->patient($booking, BookingEvent::Cancelled);
    }

    /**
     * Confirm, complete or mark as no-show, and undo the last two. A cancelled booking stays
     * cancelled, because someone else may have its spot.
     *
     * @throws BookingException
     */
    public function changeStatus(Booking $booking, BookingStatus $status): void
    {
        $from = DB::transaction(function () use ($booking, $status) {
            $from = Booking::lockForUpdate()->findOrFail($booking->id)->status;
            $visited = [BookingStatus::Completed, BookingStatus::NoShow];

            $allowed = match ($status) {
                BookingStatus::Confirmed => $from === BookingStatus::Pending || in_array($from, $visited, true),
                BookingStatus::Completed, BookingStatus::NoShow => $from !== BookingStatus::Cancelled && $from !== $status,
                default => false,
            };

            if (! $allowed) {
                throw new BookingException(BookingFailure::NotActive);
            }

            if (in_array($status, $visited, true) && $booking->date > CarbonImmutable::today()) {
                throw new BookingException(BookingFailure::NotYet);
            }

            $booking->update(['status' => $status]);
            $this->log($booking, $status->value, ['from' => $from->value]);

            return $from;
        });

        if ($from === BookingStatus::Pending && $status === BookingStatus::Confirmed) {
            $this->notifier->patient($booking, BookingEvent::Confirmed);
        }
    }

    /** @throws BookingException */
    public function reschedule(Booking $booking, string $date, string $time, ?int $doctorId, bool $force = false): void
    {
        $this->lock->run([$booking->date->toDateString(), $date], function () use ($booking, $date, $time, $doctorId, $force) {
            if (! Booking::lockForUpdate()->findOrFail($booking->id)->status->isActive()) {
                throw new BookingException(BookingFailure::NotActive);
            }

            $day = $this->availability->lockedDay($date, ignoreBookingId: $booking->id);

            if ($day->date < CarbonImmutable::today()) {
                throw new BookingException(BookingFailure::OutOfWindow);
            }

            $this->assertFits($day, $time, $doctorId, $force);
            $from = "{$booking->date->toDateString()} {$booking->start_time}";
            $booking->update([
                'date' => $day->date,
                'start_time' => $time,
                'end_time' => $day->slot($time)?->end,
                'doctor_id' => $doctorId,
                'reminded_at' => null,
            ]);
            $this->log($booking, 'rescheduled', ['from' => $from, 'to' => "{$day->date->toDateString()} {$time}", 'over_limit' => $force]);
        });

        $this->notifier->patient($booking, BookingEvent::Rescheduled);
    }

    private function assertInWindow(DayAvailability $day): void
    {
        $today = CarbonImmutable::today();

        if ($day->date < $today || $day->date > $today->addDays($this->settings->int('booking_window_days'))) {
            throw new BookingException(BookingFailure::OutOfWindow);
        }
    }

    private function assertFits(DayAvailability $day, string $time, ?int $doctorId, bool $force = false): void
    {
        $slot = $day->slot($time);

        $failure = match (true) {
            ! $day->isOpen() => BookingFailure::Closed,
            $slot === null => BookingFailure::SlotUnavailable,
            $doctorId !== null && ! $day->doctors->contains('id', $doctorId) => BookingFailure::DoctorUnavailable,
            // Not the day's status: that also counts the notice patients must give, which staff skip.
            array_all($day->slots, fn (TimeSlot $s) => $s->remaining === 0) => BookingFailure::DayFull,
            $slot->remaining === 0 => BookingFailure::SlotFull,
            default => null,
        };

        if ($failure && ! ($force && $failure->canBeForced())) {
            throw new BookingException($failure);
        }
    }

    private function store(NewBooking $new, DayAvailability $day, BookingSource $source, BookingStatus $status, bool $forced = false): Booking
    {
        $date = $day->date->toDateString();
        DB::table('daily_capacities')->where('date', $date)->increment('last_sequence');
        $sequence = DB::table('daily_capacities')->where('date', $date)->lockForUpdate()->value('last_sequence');

        $booking = Booking::create([
            'reference' => sprintf('ADC-%s-%04d', $day->date->format('Ymd'), $sequence),
            'patient_id' => Patient::record($new->patientName, $new->patientPhone, $new->patientEmail)->id,
            'service_id' => $new->serviceId,
            'doctor_id' => $new->doctorId,
            'date' => $date,
            'start_time' => $new->time,
            'end_time' => $day->slot($new->time)?->end,
            'status' => $status,
            'source' => $source,
            'patient_name' => Str::squish($new->patientName),
            'patient_phone' => $new->patientPhone,
            'patient_email' => $new->patientEmail,
            'is_new_patient' => $new->isNewPatient,
            'notes' => $new->notes,
            'admin_notes' => $new->adminNotes,
            'consent_at' => $new->consented ? now() : null,
            'cancel_token' => Str::random(40),
        ]);

        $this->log($booking, 'created', ['status' => $status->value, 'source' => $source->value, 'over_limit' => $forced]);

        return $booking;
    }

    /** @param array<string, mixed> $changes Never put patient details here. */
    private function log(Booking $booking, string $action, array $changes = []): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'booking_id' => $booking->id,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
