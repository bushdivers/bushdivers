<?php

namespace App\Console\Commands;

use App\Models\Airport;
use App\Models\Fleet;
use App\Models\User;
use App\Services\Aircraft\GenerateAircraft;
use Illuminate\Console\Command;

class TopUpMarketplace extends Command
{
    /** Pilots active this recently count; their record changes when they move. */
    public const ACTIVE_DAYS = 30;

    protected $signature = 'va:top-up-marketplace';

    protected $description = 'Keep used aircraft for sale around the airports where active pilots are';

    public function handle(GenerateAircraft $generateAircraft): int
    {
        $fleets = Fleet::where('used_low_price', '>', 0)->whereHas('variants')->get();

        $airportIds = User::where('updated_at', '>=', now()->subDays(self::ACTIVE_DAYS))
            ->whereNotNull('current_airport_id')
            ->distinct()
            ->pluck('current_airport_id');

        $generated = 0;
        foreach (Airport::whereIn('id', $airportIds)->get() as $airport) {
            $generated += $generateAircraft->topUp($airport, $fleets);
        }

        $this->info("Generated {$generated} aircraft for sale around {$airportIds->count()} airports");

        return self::SUCCESS;
    }
}
