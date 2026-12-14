<?php

namespace App\Http\Middleware;

use App\Services\ClinicSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'clinicName' => fn () => app(ClinicSettings::class)->string('clinic_name'),
            'auth' => [
                'user' => $user ? ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'isAdmin' => $user->isAdmin()] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'booked' => fn () => $request->session()->get('booked'),
            ],
        ];
    }
}
