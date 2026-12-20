<?php

namespace App\Console\Commands;

use App\Services\Aircraft\UpdateFleetFuelBurn;
use Illuminate\Console\Command;

class UpdateFuelBurn extends Command
{
    protected $signature = 'va:update-fuel-burn';

    protected $description = 'Set each aircraft type\'s fuel burn from the flights flown in it';

    public function handle(UpdateFleetFuelBurn $updateFleetFuelBurn): int
    {
        $updated = $updateFleetFuelBurn->execute();
        $this->info('Updated the fuel burn of '.$updated.' aircraft types');

        return 0;
    }
}
