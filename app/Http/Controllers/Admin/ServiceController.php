<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Services', [
            'services' => Service::orderBy('sort')->orderBy('name')
                ->get(['id', 'name', 'description', 'duration_minutes', 'price_from', 'sort', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        $slug = Str::slug($data['name']) ?: 'service';

        Service::create([...$data, 'slug' => Service::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(5)) : $slug]);

        return back()->with('success', 'Service added.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($this->data($request));

        return back()->with('success', 'Service saved.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return back()->with('success', 'Service deleted. Past bookings are kept.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'between:5,480'],
            'price_from' => ['nullable', 'integer', 'between:0,1000000'],
            'sort' => ['required', 'integer', 'between:0,1000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
