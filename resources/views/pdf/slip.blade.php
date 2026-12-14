<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $booking->reference }}</title>@include('pdf.style')</head>
<body>
    @include('pdf.header')
    <h1>Booking slip</h1>
    <table>
        @foreach ([
            'Reference' => $booking->reference,
            'Date' => $booking->date->format('l, F j, Y'),
            'Time' => $booking->startsAt()->format('g:i A').' to '.$booking->endsAt()->format('g:i A'),
            'Patient' => $booking->patient_name,
            'Mobile' => $booking->patient_phone,
            'Service' => $booking->service?->name ?? 'Consultation',
            'Doctor' => $booking->doctor?->name ?? 'Whoever is available',
            'Status' => $booking->status->label(),
        ] as $label => $value)
            <tr><th style="width:90px">{{ $label }}</th><td class="strong">{{ $value }}</td></tr>
        @endforeach
    </table>
    <p style="margin-top:18px">Please arrive 10 minutes early. Payment is made at the clinic after your treatment.</p>
</body>
</html>
