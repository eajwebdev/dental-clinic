<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Daily schedule</title>@include('pdf.style')</head>
<body>
    @include('pdf.header')
    <h1>{{ $day->date->format('l, F j, Y') }}</h1>
    <p>
        {{ $day->isOpen() ? "{$day->booked} of {$day->capacity} booked" : 'Closed' }}
        @if ($day->doctors->isNotEmpty())
            | {{ $day->doctors->pluck('short_name')->join(', ') }} in
        @endif
    </p>
    <table>
        <thead>
            <tr><th>Time</th><th>Patient</th><th>Mobile</th><th>Service</th><th>Doctor</th><th>Status</th><th>Notes</th></tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td class="strong" style="white-space:nowrap">{{ $booking->startsAt()->format('g:i A') }}</td>
                    <td class="strong">{{ $booking->patient_name }}{{ $booking->is_new_patient ? ' (new)' : '' }}</td>
                    <td style="white-space:nowrap">{{ $booking->patient_phone }}</td>
                    <td>{{ $booking->service?->name }}</td>
                    <td>{{ $booking->doctor?->short_name }}</td>
                    <td>{{ $booking->status->label() }}</td>
                    <td>{{ collect([$booking->notes, $booking->admin_notes])->filter()->join(' | ') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No bookings on this day.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
