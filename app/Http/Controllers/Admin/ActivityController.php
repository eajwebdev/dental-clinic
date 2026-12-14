<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Admin/Activity', [
            'entries' => ActivityLog::with(['user', 'booking'])->latest('id')->paginate(50)->through(fn (ActivityLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'changes' => $log->changes,
                'by' => $log->user->name ?? 'Patient or website',
                'at' => $log->created_at?->format('D, M j · g:i A'),
                'bookingId' => $log->booking_id,
                'reference' => $log->booking?->reference,
            ]),
        ]);
    }
}
