<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Made-up payments for the made-up December visits. The amounts are placeholders, not the clinic's prices.
 * Run by DemoDecemberSeeder, or alone to add payments to bookings that are already there.
 */
class DemoPaymentSeeder extends Seeder
{
    private const AMOUNTS = [
        'Cleaning / Oral Prophylaxis' => [800, 1000, 1200],
        'Fillings' => [800, 1000, 1500, 1800],
        'Extraction' => [700, 1000, 1500],
        'Braces / Orthodontics' => [1000, 1500, 2000],
        'Root Canal' => [5000, 6500, 8000],
        'Dentures' => [4500, 7000],
        'Crowns / Bridges' => [6000, 8500],
        'Whitening' => [5000, 6000],
    ];

    /** Repeated ones come up more often. */
    private const METHODS = ['cash', 'cash', 'cash', 'gcash', 'gcash', 'maya', 'card', 'qr_ph'];

    public function run(PaymentService $payments): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Made-up payments never belong on the live site.');
        }

        $random = new Randomizer(new Mt19937(20261202));
        $pick = fn (array $items) => $items[$random->getInt(0, count($items) - 1)];
        $frozen = CarbonImmutable::getTestNow();
        $now = CarbonImmutable::now();

        // Only the made-up patients have numbers that start with 0900.
        $bookings = Booking::with('service')->where('status', BookingStatus::Completed)->where('patient_phone', 'like', '0900%')
            ->whereBetween('date', ['2026-12-01', '2026-12-14'])->doesntHave('payments')
            ->orderBy('date')->orderBy('start_time')->orderBy('id')->get();
        $finished = ActivityLog::where('action', 'completed')->whereIn('booking_id', $bookings->modelKeys())->orderBy('id')->pluck('created_at', 'booking_id');
        $staff = User::orderBy('id')->first();

        try {
            DB::transaction(function () use ($bookings, $finished, $payments, $random, $pick, $now, $staff) {
                if ($staff) {
                    Auth::setUser($staff);
                }

                foreach ($bookings as $booking) {
                    $method = PaymentMethod::from($pick(self::METHODS));
                    $reference = $method === PaymentMethod::Cash ? null : (string) $random->getInt(1000000000, 9999999999);
                    $at = CarbonImmutable::parse($finished[$booking->id] ?? $booking->endsAt())->addMinutes($random->getInt(1, 6));

                    CarbonImmutable::setTestNow($at->min($now));
                    $payments->record($booking, $pick(self::AMOUNTS[$booking->service->name ?? ''] ?? [300, 500]), $method, $reference);
                }
            });
        } finally {
            CarbonImmutable::setTestNow($frozen);
            Auth::guard()->forgetUser();
        }

        $this->command->info($bookings->count().' payments added.');
    }
}
