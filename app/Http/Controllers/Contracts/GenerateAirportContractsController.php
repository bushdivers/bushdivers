<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Services\Contracts\GetAvailableContracts;
use App\Services\Contracts\TopUpContracts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Tops up an airport's contracts. The airport page calls this when it opens
 * with `needsContracts`, so that opening (or prefetching) the page never
 * writes anything.
 */
class GenerateAirportContractsController extends Controller
{
    public function __invoke(string $icao, GetAvailableContracts $getAvailableContracts, TopUpContracts $topUpContracts): RedirectResponse
    {
        $airport = Airport::where('identifier', strtoupper($icao))->firstOrFail();

        $count = $getAvailableContracts->execute($airport, Auth::user())->count();
        $topUpContracts->execute($airport, $count);

        return redirect()->back();
    }
}
