<?php

namespace App\Http\Controllers\Pireps;

use App\Http\Controllers\Controller;
use App\Services\Pireps\GetLiveFlights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class ShowLiveFlightsController extends Controller
{
    /** The page polls every 10s; share one query between everyone watching. */
    public const CACHE_SECONDS = 9;

    public function __construct(protected GetLiveFlights $getLiveFlights)
    {
    }

    public function __invoke(Request $request): Response
    {
        $live = Cache::remember('live-flights-page', self::CACHE_SECONDS, fn () => [
            'flights' => $this->getLiveFlights->execute(),
            'updatedAt' => now()->toIso8601String(),
        ]);

        return Inertia::render('Flights/LiveFlights', $live);
    }
}
