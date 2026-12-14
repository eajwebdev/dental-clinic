<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Records money received at the clinic. Nothing is charged online. */
class PaymentService
{
    /** @throws ValidationException */
    public function record(Booking $booking, int $amount, PaymentMethod $method, ?string $reference = null): Payment
    {
        return DB::transaction(function () use ($booking, $amount, $method, $reference) {
            $status = Booking::lockForUpdate()->findOrFail($booking->id)->status;

            // Confirmed bookings are allowed too, for down payments.
            if (! in_array($status, [BookingStatus::Confirmed, BookingStatus::Completed], true)) {
                throw ValidationException::withMessages(['amount' => 'Only confirmed or completed bookings can have a payment.']);
            }

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'received_by' => Auth::id(),
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'paid_at' => now(),
            ]);
            $this->log($payment, 'paid');

            return $payment;
        });
    }

    public function void(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            // Only the first of two clicks changes a row, so the history shows one void.
            if (Payment::valid()->whereKey($payment->id)->update(['voided_at' => now()])) {
                $this->log($payment, 'payment_voided');
            }
        });
    }

    private function log(Payment $payment, string $action): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'booking_id' => $payment->booking_id,
            'action' => $action,
            'changes' => ['amount' => '₱'.number_format($payment->amount), 'method' => $payment->method->label()],
        ]);
    }
}
