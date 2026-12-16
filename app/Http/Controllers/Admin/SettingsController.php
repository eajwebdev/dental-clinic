<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingMode;
use App\Http\Controllers\Controller;
use App\Services\ClinicSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(ClinicSettings $settings): Response
    {
        return Inertia::render('Admin/Settings', ['settings' => $settings->all()]);
    }

    public function update(Request $request, ClinicSettings $settings): RedirectResponse
    {
        // Accepts a pasted link such as https://m.me/page or https://www.facebook.com/page/.
        $page = preg_replace('#^(https?://)?((www|web|m)\.)?(m\.me|facebook\.com|messenger\.com/t)/#i', '', $request->string('messenger_page')->trim()->toString());
        $request->merge(['messenger_page' => trim((string) strtok((string) $page, '?'), '/@ ')]);

        $data = $request->validate([
            'booking_mode' => ['required', Rule::enum(BookingMode::class)],
            'messenger_page' => ['nullable', 'required_unless:booking_mode,online', 'regex:/^[A-Za-z0-9.\-_]+$/', 'max:100'],
            'default_daily_max' => ['required', 'integer', 'between:1,500'],
            'slot_minutes' => ['required', 'integer', 'between:10,240'],
            'slot_capacity' => ['required', 'integer', 'between:1,50'],
            'booking_window_days' => ['required', 'integer', 'between:1,365'],
            'lead_time_minutes' => ['required', 'integer', 'between:0,10080'],
            'low_slots_threshold' => ['required', 'integer', 'between:0,100'],
            'require_confirmation' => ['required', 'boolean'],
            'cancellation_cutoff_hours' => ['required', 'integer', 'between:0,336'],
            'clinic_name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'phone_globe' => ['nullable', 'string', 'max:30'],
            'phone_smart' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'address' => ['required', 'string', 'max:300'],
            'facebook_url' => ['nullable', 'url:https', 'max:300'],
            'map_embed_url' => ['nullable', 'url:https', 'starts_with:https://www.google.com/maps', 'max:2000'],
            'banner_text' => ['nullable', 'string', 'max:200'],
            'notification_email' => ['nullable', 'email:rfc', 'max:150'],
            'attendance_require_location' => ['required', 'boolean'],
            'attendance_latitude' => ['nullable', 'required_if_accepted:attendance_require_location', 'numeric', 'between:-90,90'],
            'attendance_longitude' => ['nullable', 'required_if_accepted:attendance_require_location', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['required', 'integer', 'between:20,5000'],
            'attendance_face_threshold' => ['required', 'numeric', Rule::in([0.45, 0.5, 0.55])],
            'attendance_start_time' => ['required', 'date_format:H:i'],
            'attendance_grace_minutes' => ['required', 'integer', 'between:0,240'],
        ], [
            'attendance_latitude.required_if_accepted' => 'Set the clinic location to require it.',
            'attendance_longitude.required_if_accepted' => 'Set the clinic location to require it.',
            'messenger_page.required_unless' => 'Add your Messenger page name to use Messenger booking.',
            'messenger_page.regex' => 'Enter only the page name, for example alipandentalclinic.',
            'map_embed_url.starts_with' => 'Use the link inside Google Maps > Share > Embed a map. It starts with https://www.google.com/maps.',
        ]);
        $data['attendance_face_threshold'] = (float) $data['attendance_face_threshold'];
        $settings->update(array_map(fn ($value) => $value ?? '', $data));

        return back()->with('success', 'Settings saved.');
    }
}
