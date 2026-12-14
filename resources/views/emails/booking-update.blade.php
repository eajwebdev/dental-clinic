@extends('emails.layout')
@section('title', $event->subject())
@section('content')
    <h1 style="margin:0 0 12px;color:#33422F;font-family:Georgia,serif;font-size:26px;line-height:1.25">{{ $event->subject() }}</h1>
    <p style="margin:0">Hi {{ $booking->patient_name }},</p>
    <p style="margin:12px 0 0">{{ $event->intro() }}</p>

    @include('emails.details', ['rows' => [
        'When' => $booking->whenLabel(),
        'Service' => $booking->service?->name,
        'Doctor' => $booking->doctor?->name,
        'Reference' => $booking->reference,
        'Reason' => $event === App\Enums\BookingEvent::Cancelled ? $booking->cancelled_reason : null,
    ]])

    @if ($event !== App\Enums\BookingEvent::Cancelled)
        <p style="margin:0 0 16px">
            <a href="{{ $booking->manageUrl() }}" style="display:inline-block;background:#4F6348;color:#F2F0E8;text-decoration:none;font-weight:bold;padding:13px 26px;border-radius:999px">View or cancel booking</a>
        </p>
        <p style="margin:0;color:#62625B;font-size:14px">
            You can cancel online up to {{ $clinic['cancellation_cutoff_hours'] }} hours before your visit. After that, please call us.
            Keep this email private, because the button opens your booking without a password.
        </p>
    @endif
@endsection
