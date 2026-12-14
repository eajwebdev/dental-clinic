<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'between:1,1000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:60'],
        ]);
        $payment = $this->payments->record($booking, (int) $data['amount'], PaymentMethod::from($data['method']), $data['reference'] ?? null);

        return back()->with('success', '₱'.number_format($payment->amount)." from {$booking->patient_name} added to sales.");
    }

    public function void(Payment $payment): RedirectResponse
    {
        $this->payments->void($payment);

        return back()->with('success', 'Payment voided. It no longer counts in sales.');
    }
}
