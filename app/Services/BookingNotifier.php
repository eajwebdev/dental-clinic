<?php

namespace App\Services;

use App\Enums\BookingEvent;
use App\Mail\BookingUpdate;
use App\Mail\ClinicNewBooking;
use App\Models\Booking;
use App\Services\Sms\SmsChannel;
use Illuminate\Support\Facades\Mail;

class BookingNotifier
{
    public function __construct(private readonly ClinicSettings $settings, private readonly SmsChannel $sms) {}

    /** A failed message is reported but never undoes or blocks the booking itself. */
    public function patient(Booking $booking, BookingEvent $event): void
    {
        rescue(function () use ($booking, $event) {
            if ($booking->patient_email) {
                Mail::to($booking->patient_email)->queue(new BookingUpdate($booking, $event));
            }
        });

        rescue(fn () => $this->sms->send(
            $booking->patient_phone,
            "{$this->settings->string('clinic_name')}: {$event->subject()}. {$booking->whenLabel()}. Ref {$booking->reference}",
        ));
    }

    public function clinic(Booking $booking): void
    {
        if ($email = $this->settings->string('notification_email')) {
            rescue(fn () => Mail::to($email)->queue(new ClinicNewBooking($booking)));
        }
    }
}
