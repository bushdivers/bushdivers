<?php

namespace App\Services\Rentals;

use App\Models\Enums\TransactionTypes;
use App\Models\Rental;
use App\Services\Finance\AddUserTransaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class EndRental
{
    public function __construct(
        protected CalcRentalReturn $calcRentalReturn,
        protected AddUserTransaction $addUserTransaction
    ) {
    }

    /**
     * Return a rental: charge any return charges (minimum, late, drop-off)
     * to the renter and make it available again.
     *
     * @return float what was charged on return
     */
    public function execute(Rental $rental, ?CarbonInterface $now = null): float
    {
        // Locked, and nothing happens if it's already back, so a double click
        // or the late-return job running at the same time can't charge twice.
        return DB::transaction(function () use ($rental, $now) {
            $locked = Rental::lockForUpdate()->find($rental->id);
            if (!$locked?->is_active) {
                return 0.0;
            }

            $charges = $this->calcRentalReturn->execute($locked, $now);

            if ($charges['total'] > 0) {
                $this->addUserTransaction->execute($locked->user_id, TransactionTypes::Rental, -$charges['total']);
            }

            $locked->is_active = false;
            $locked->save();
            $rental->is_active = false;

            return $charges['total'];
        });
    }
}
