<?php

namespace App\Services\Rentals;

use App\Models\Enums\TransactionTypes;
use App\Models\Rental;
use App\Services\Finance\AddUserTransaction;
use Carbon\CarbonInterface;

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
        $charges = $this->calcRentalReturn->execute($rental, $now);

        if ($charges['total'] > 0) {
            $this->addUserTransaction->execute($rental->user_id, TransactionTypes::Rental, -$charges['total']);
        }

        $rental->is_active = false;
        $rental->save();

        return $charges['total'];
    }
}
