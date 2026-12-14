@extends('emails.layout')
@section('title', 'New online booking')
@section('content')
    <h1 style="margin:0 0 12px;color:#33422F;font-family:Georgia,serif;font-size:26px;line-height:1.25">New online booking</h1>
    <p style="margin:0">
        {{ $booking->status === App\Enums\BookingStatus::Pending ? 'This booking is waiting for you to confirm it.' : 'This booking was confirmed automatically.' }}
    </p>

    @include('emails.details', ['rows' => [
        'When' => $booking->whenLabel(),
        'Patient' => $booking->patient_name.($booking->is_new_patient ? ' (new)' : ' (returning)'),
        'Mobile' => $booking->patient_phone,
        'Email' => $booking->patient_email,
        'Service' => $booking->service?->name ?? 'Not sure / Consultation',
        'Doctor' => $booking->doctor?->name ?? 'No preference',
        'Concern' => $booking->notes,
        'Reference' => $booking->reference,
    ]])

    <a href="{{ route('admin.dashboard') }}" style="display:inline-block;background:#4F6348;color:#F2F0E8;text-decoration:none;font-weight:bold;padding:13px 26px;border-radius:999px">Open admin panel</a>
@endsection
