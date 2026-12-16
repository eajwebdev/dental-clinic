<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\ClinicSettings;
use App\Services\FaceMatcher;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Employees', [
            'employees' => Employee::orderByDesc('is_active')->orderBy('name')->get()->map(fn (Employee $employee) => [
                ...$employee->only(['id', 'name', 'position', 'phone', 'is_active']),
                'enrolledAt' => $employee->face_enrolled_at?->format('M j, Y'),
                'photo' => $employee->face_photo_path ? "/admin/employees/{$employee->id}/photo?v={$employee->face_enrolled_at?->timestamp}" : null,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Employee::create($this->validated($request));

        return back()->with('success', "{$employee->name} added. Register their face next.");
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validated($request));

        return back()->with('success', "{$employee->name} saved.");
    }

    /** Saves the face fingerprints taken in the browser. Re-registering replaces the old ones. */
    public function enroll(Request $request, Employee $employee, ClinicSettings $settings, FaceMatcher $matcher): RedirectResponse
    {
        $data = $request->validate([
            'descriptors' => ['required', 'array', 'between:3,5'],
            'descriptors.*' => ['required', 'array', 'size:'.FaceMatcher::LENGTH],
            'descriptors.*.*' => ['required', 'numeric', 'between:-2,2'],
            'photo' => ['required', 'string', 'starts_with:data:image/jpeg;base64,', 'max:700000'],
        ]);
        $samples = array_map(fn (array $sample) => array_map(fn ($value) => round((float) $value, 6), $sample), $data['descriptors']);

        // The same face under two names would clock in the wrong person.
        $others = Employee::active()->whereKeyNot($employee->id)->whereNotNull('face_enrolled_at')->get();
        $threshold = (float) $settings->float('attendance_face_threshold');
        foreach ($samples as $sample) {
            $match = $matcher->closest($sample, $others);
            if ($match && $match['distance'] <= $threshold) {
                throw ValidationException::withMessages(['face' => "This face looks like {$match['employee']->name}, who is already registered."]);
            }
        }

        try {
            $path = ImageStore::putSnapshot($data['photo'], 'faces', 320);
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['face' => 'The photo could not be read. Try again.']);
        }

        $old = $employee->face_photo_path;
        $employee->update(['face_descriptors' => $samples, 'face_photo_path' => $path, 'face_enrolled_at' => now()]);
        ImageStore::delete($old, 'local');

        return back()->with('success', "{$employee->name}'s face is registered.");
    }

    public function forget(Employee $employee): RedirectResponse
    {
        ImageStore::delete($employee->face_photo_path, 'local');
        $employee->update(['face_descriptors' => null, 'face_photo_path' => null, 'face_enrolled_at' => null]);

        return back()->with('success', "{$employee->name}'s face data is deleted.");
    }

    public function photo(Employee $employee): StreamedResponse
    {
        abort_unless($employee->face_photo_path && Storage::disk('local')->exists($employee->face_photo_path), 404);

        return Storage::disk('local')->response($employee->face_photo_path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
