<?php

namespace App\Http\Controllers\Admin\Hubs;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class ShowHubsController extends Controller
{
    /** Company hubs, open and being built, with what's based at each. */
    public function __invoke(): Response
    {
        $based = Aircraft::query()->where('owner_id', 0)->whereNotNull('hub_id')
            ->selectRaw('hub_id, count(*) as n')->groupBy('hub_id')->pluck('n', 'hub_id');
        $here = Aircraft::query()->where('owner_id', 0)
            ->selectRaw('current_airport_id, count(*) as n')->groupBy('current_airport_id')->pluck('n', 'current_airport_id');
        $pilots = User::query()->where('is_active', true)
            ->selectRaw('current_airport_id, count(*) as n')->groupBy('current_airport_id')->pluck('n', 'current_airport_id');

        return Inertia::render('Admin/HubsList', [
            'hubs' => Airport::query()->where('is_hub', true)
                ->orderBy('hub_in_progress')->orderBy('identifier')
                ->get()
                ->map(fn (Airport $a) => [
                    'id' => $a->id,
                    'identifier' => $a->identifier,
                    'name' => $a->name,
                    'location' => $a->location,
                    'country' => $a->country,
                    'planned' => (bool) $a->hub_in_progress,
                    'basedAircraft' => (int) ($based[$a->id] ?? 0),
                    'aircraftHere' => (int) ($here[$a->id] ?? 0),
                    'pilotsHere' => (int) ($pilots[$a->id] ?? 0),
                ]),
        ]);
    }
}
