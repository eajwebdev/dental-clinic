<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Support\BookingRow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';

        return Inertia::render('Admin/Patients/Index', [
            'search' => $search,
            'patients' => Patient::query()
                ->when($search !== '', function (Builder $query) use ($search) {
                    $digits = (string) preg_replace('/\D/', '', $search);
                    $query->where(fn (Builder $q) => $q->whereLike('name', '%'.str_replace(['%', '_'], '', $search).'%')
                        ->when(strlen($digits) >= 4, fn (Builder $q) => $q->orWhereLike('phone', "%{$digits}%")));
                })
                ->withCount('bookings')->withMax('bookings', 'date')->orderBy('name')->paginate(25)->withQueryString()
                ->through(fn (Patient $patient) => [
                    'id' => $patient->id,
                    'name' => $patient->name,
                    'phone' => $patient->phone,
                    'email' => $patient->email,
                    'visits' => $patient->getAttribute('bookings_count'),
                    'last' => $patient->getAttribute('bookings_max_date') ? substr((string) $patient->getAttribute('bookings_max_date'), 0, 10) : null,
                ]),
        ]);
    }

    public function show(Patient $patient): Response
    {
        return Inertia::render('Admin/Patients/Show', [
            'patient' => $patient->only(['id', 'name', 'phone', 'email', 'notes']),
            'bookings' => $patient->bookings()->with(['service', 'doctor'])->orderByDesc('date')->orderByDesc('start_time')->get()->map(BookingRow::from(...)),
        ]);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $patient->update($request->validate(['notes' => ['nullable', 'string', 'max:5000']]));

        return back()->with('success', 'Notes saved.');
    }
}
