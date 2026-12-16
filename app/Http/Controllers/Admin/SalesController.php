<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalesController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $today = CarbonImmutable::today();
        $month = isset($data['month']) ? CarbonImmutable::parse("{$data['month']}-01") : $today->startOfMonth();
        $payments = fn () => $this->between($month, $month->endOfMonth());

        $byDay = $payments()->toBase()->selectRaw('date(paid_at) as day, sum(amount) as total')->groupByRaw('date(paid_at)')->pluck('total', 'day');
        $share = fn (string $name, object $row) => ['name' => $name, 'total' => (int) $row->total, 'count' => (int) $row->paid];

        return Inertia::render('Admin/Sales', [
            'month' => $month->format('Y-m'),
            'previous' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'today' => $today->toDateString(),
            'totals' => [
                'today' => (int) $this->between($today, $today->endOfDay())->sum('amount'),
                'week' => (int) $this->between($today->startOfWeek(CarbonInterface::MONDAY), $today->endOfWeek(CarbonInterface::SUNDAY))->sum('amount'),
                'month' => (int) $payments()->sum('amount'),
                'expenses' => (int) Expense::whereBetween('date', [$month->toDateString(), $month->endOfMonth()->toDateString()])->sum('amount'),
            ],
            'days' => array_map(function (int $day) use ($month, $byDay) {
                $date = $month->setDay($day)->toDateString();

                return ['date' => $date, 'total' => (int) ($byDay[$date] ?? 0)];
            }, range(1, $month->daysInMonth)),
            'methods' => $payments()->toBase()->selectRaw('method, sum(amount) as total, count(*) as paid')
                ->groupBy('method')->orderByDesc('total')->get()
                ->map(fn (object $row) => $share(PaymentMethod::from($row->method)->label(), $row)),
            'services' => $payments()->toBase()->join('bookings', 'bookings.id', '=', 'payments.booking_id')
                ->leftJoin('services', 'services.id', '=', 'bookings.service_id')
                ->selectRaw('services.name, sum(payments.amount) as total, count(*) as paid')
                ->groupBy('services.name')->orderByDesc('total')->get()
                ->map(fn (object $row) => $share($row->name ?? 'Not set', $row)),
            'payments' => Payment::with(['booking.service', 'receiver'])->whereBetween('paid_at', [$month, $month->endOfMonth()])
                ->latest('paid_at')->latest('id')->paginate(15)->withQueryString()
                ->through(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'bookingId' => $payment->booking_id,
                    'name' => $payment->booking?->patient_name,
                    'service' => $payment->booking->service->name ?? 'Consultation',
                    'amount' => $payment->amount,
                    'method' => $payment->method->label(),
                    'at' => $payment->paid_at->format('D, M j · g:i A'),
                    'voided' => $payment->voided_at !== null,
                ]),
        ]);
    }

    /** @return Builder<Payment> */
    private function between(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Payment::valid()->whereBetween('payments.paid_at', [$from, $to]);
    }
}
