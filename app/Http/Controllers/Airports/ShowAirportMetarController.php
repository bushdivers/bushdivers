<?php

namespace App\Http\Controllers\Airports;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Services\Weather\GetMetarForAirport;
use Illuminate\Http\JsonResponse;

/**
 * The decoded METAR nearest an airport, as JSON: a lookup for pages that
 * show weather somewhere other than the airport they're on (e.g. a
 * contract's destination on Find contracts).
 */
class ShowAirportMetarController extends Controller
{
    public function __invoke(string $icao, GetMetarForAirport $getMetarForAirport): JsonResponse
    {
        $airport = Airport::where('identifier', strtoupper($icao))->firstOrFail();

        return response()->json(['metar' => $getMetarForAirport->getPrimaryMetar($airport)]);
    }
}
