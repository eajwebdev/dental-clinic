<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Doctors', [
            'doctors' => Doctor::orderBy('sort')->orderBy('id')->get()->map(fn (Doctor $doctor) => [
                ...$doctor->only(['id', 'name', 'short_name', 'title', 'bio', 'credentials', 'working_days', 'sort', 'is_active']),
                'photo' => $doctor->photoUrl(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $doctor = new Doctor;
        $this->save($doctor, $request);

        return back()->with('success', "{$doctor->short_name} added.");
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->save($doctor, $request);

        return back()->with('success', "{$doctor->short_name} saved.");
    }

    private function save(Doctor $doctor, Request $request): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'short_name' => ['required', 'string', 'max:50'],
            'title' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'credentials' => ['nullable', 'string', 'max:2000'],
            'working_days' => ['present', 'array'],
            'working_days.*' => ['integer', 'between:0,6', 'distinct'],
            'sort' => ['required', 'integer', 'between:0,1000'],
            'is_active' => ['required', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
        ]);
        $old = $doctor->exists ? $doctor->photo_path : null;
        $doctor->fill(Arr::except($data, 'photo'));
        $doctor->working_days = array_map(intval(...), $data['working_days']);

        if ($photo = $request->file('photo')) {
            $doctor->photo_path = ImageStore::put($photo, 'doctors', 800);
        }

        $doctor->save();

        if ($old && $old !== $doctor->photo_path) {
            ImageStore::delete($old);
        }
    }
}
