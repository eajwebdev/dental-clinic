<?php

namespace App\Mail;

use App\Enums\BookingEvent;
use App\Models\Booking;
use App\Services\ClinicSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingUpdate extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking, public BookingEvent $event) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->event->subject()} ({$this->booking->reference})");
    }

    public function content(): Content
    {
        $this->booking->loadMissing(['service', 'doctor']);

        return new Content(view: 'emails.booking-update', with: ['clinic' => app(ClinicSettings::class)->all()]);
    }
}
