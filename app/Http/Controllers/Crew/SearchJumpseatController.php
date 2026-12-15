<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Services\Airports\CalcCostOfJumpseat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchJumpseatController extends Controller
{
    public function __construct(protected CalcCostOfJumpseat $calcCostOfJumpseat)
    {
    }

    /**
     * Airports the pilot could jumpseat to whose ICAO starts with, or whose
     * name contains, the search: ICAO matches first, then nearest, each with
     * its distance and fare from where the pilot is.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => 'required|string|min:2|max:40']);
        $user = Auth::user();
        $from = $user->location;
        $term = addcslashes(strtoupper(trim($validated['q'])), '%_\\');

        $airports = Airport::whereClosed(false)
            ->forUser($user)
            ->where('id', '!=', $from->id)
            ->where(fn ($q) => $q
                ->where('identifier', 'like', $term.'%')
                ->orWhere('name', 'like', '%'.$term.'%'))
            ->withRangeTo($from)
            ->orderByRaw('identifier like ? desc', [$term.'%'])
            ->orderBy('distance')
            ->limit(8)
            ->get()
            ->map(fn (Airport $airport) => [
                'identifier' => $airport->identifier,
                'name' => $airport->name,
                'location' => $airport->location,
                'country' => $airport->country,
                'isHub' => (bool) $airport->is_hub,
                ...$this->calcCostOfJumpseat->between($from, $airport),
            ]);

        return response()->json(['airports' => $airports]);
    }
}
