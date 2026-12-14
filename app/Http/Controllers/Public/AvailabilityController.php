<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\AvailabilityCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __invoke(Request $request, AvailabilityCache $availability): JsonResponse
    {
        $request->validate(['month' => [
            'required',
            'date_format:Y-m',
            'after_or_equal:'.today()->startOfMonth()->subYear()->format('Y-m'),
            'before_or_equal:'.today()->startOfMonth()->addYear()->format('Y-m'),
        ]]);
        $month = $request->string('month')->toString();

        return response()->json(['month' => $month, 'days' => $availability->month($month)]);
    }
}
