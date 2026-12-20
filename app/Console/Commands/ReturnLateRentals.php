<?php

namespace App\Console\Commands;

use App\Models\Enums\PirepState;
use App\Models\Enums\RentalTerms;
use App\Models\Pirep;
use App\Models\Rental;
use App\Services\Rentals\EndRental;
use Illuminate\Console\Command;

class ReturnLateRentals extends Command
{
    protected $signature = 'va:return-late-rentals';

    protected $description = 'Return rentals that are a week late, charging their return charges';

    public function handle(EndRental $endRental): int
    {
        $rentals = Rental::with('fleet')
            ->where('is_active', true)
            ->where('return_by', '<', now()->subDays(RentalTerms::AUTO_RETURN_DAYS_LATE))
            ->whereNotIn('id', Pirep::select('aircraft_id')
                ->where('is_rental', true)
                ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS]))
            ->get();

        foreach ($rentals as $rental) {
            $endRental->execute($rental);
        }

        $this->info('Returned '.$rentals->count().' late rentals');

        return self::SUCCESS;
    }
}
