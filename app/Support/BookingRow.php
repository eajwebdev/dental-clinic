<?php

namespace App\Support;

use App\Models\Booking;

/** The shape of a booking in the admin panel. */
class BookingRow
{
    /** @return array<string, mixed> */
    public static function from(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'date' => $booking->date->toDateString(),
            'time' => $booking->start_time,
            'end' => $booking->end_time,
            'status' => $booking->status->value,
            'source' => $booking->source->value,
            'name' => $booking->patient_name,
            'phone' => $booking->patient_phone,
            'email' => $booking->patient_email,
            'isNew' => $booking->is_new_patient,
            'notes' => $booking->notes,
            'adminNotes' => $booking->admin_notes,
            'cancelledReason' => $booking->cancelled_reason,
            'patientId' => $booking->patient_id,
            'service' => $booking->service?->name,
            'doctorId' => $booking->doctor_id,
            'doctor' => $booking->doctor?->short_name,
        ];
    }
}
