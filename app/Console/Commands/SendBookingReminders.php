<?php

namespace App\Console\Commands;

use App\Enums\BookingEvent;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingNotifier;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'bookings:remind';

    protected $description = 'Remind patients with a confirmed appointment tomorrow';

    public function handle(BookingNotifier $notifier): int
    {
        $bookings = Booking::where('date', today()->addDay()->toDateString())
            ->where('status', BookingStatus::Confirmed)
            ->whereNull('reminded_at')
            ->get();

        foreach ($bookings as $booking) {
            $booking->update(['reminded_at' => now()]);
            $notifier->patient($booking, BookingEvent::Reminder);
        }

        $this->info("Reminders queued: {$bookings->count()}");

        return self::SUCCESS;
    }
}
