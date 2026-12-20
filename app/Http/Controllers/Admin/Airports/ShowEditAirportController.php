<?php

namespace App\Http\Controllers\Admin\Airports;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use Inertia\Inertia;
use Inertia\Response;

class ShowEditAirportController extends Controller
{
    /** A third-party airport; its code, position and country are fixed. */
    public function __invoke(int $id): Response
    {
        $a = Airport::thirdParty()->findOrFail($id);

        return Inertia::render('Admin/AirportEdit', [
            'airport' => [
                'id' => $a->id,
                'identifier' => $a->identifier,
                'name' => $a->name,
                'location' => $a->location,
                'country' => $a->country,
                'lat' => (float) $a->lat,
                'lon' => (float) $a->lon,
                'magneticVariance' => (float) $a->magnetic_variance,
                'altitude' => $a->altitude === null ? null : (int) $a->altitude,
                'size' => $a->size === null ? null : (int) $a->size,
                'runwayLength' => $a->longest_runway_length === null ? null : (int) $a->longest_runway_length,
                'runwayWidth' => $a->longest_runway_width === null ? null : (int) $a->longest_runway_width,
                'surface' => $a->longest_runway_surface,
                'avgas' => (bool) $a->has_avgas,
                'jet' => (bool) $a->has_jetfuel,
            ],
            'countries' => [],
        ]);
    }
}
