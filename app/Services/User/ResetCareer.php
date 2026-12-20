<?php

namespace App\Services\User;

use App\Models\Aircraft;
use App\Models\Enums\FinancialConsts;
use App\Models\Enums\TransactionTypes;
use App\Models\Enums\TripStatus;
use App\Models\Loan;
use App\Models\Rental;
use App\Models\Trip;
use App\Models\User;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Support\Facades\DB;

class ResetCareer
{
    public function __construct(
        protected AddUserTransaction $addUserTransaction,
        protected CalcAircraftSalePrice $calcAircraftSalePrice
    ) {
    }

    /**
     * Starts the pilot again: no loans, aircraft, rentals or money, then the
     * welcome bonus. All or nothing. The caller makes sure no flight is open.
     */
    public function execute(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            // user loan reset
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $user->loan = 0.00;
            $user->is_defaulted = false;
            $user->save();
            Loan::where('user_id', $userId)->delete();

            // Unfinished trips planned with the pilot's own aircraft or rentals
            // can't be flown once those are gone.
            $aircraft = Aircraft::with('fleet')->where('owner_id', $userId)->get();
            $rentalIds = Rental::where('user_id', $userId)->where('is_active', true)->pluck('id');
            Trip::where('user_id', $userId)
                ->where('status', '!=', TripStatus::COMPLETED)
                ->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('is_rental', false)->whereIn('aircraft_id', $aircraft->pluck('id')))
                    ->orWhere(fn ($q) => $q->where('is_rental', true)->whereIn('aircraft_id', $rentalIds)))
                ->delete();

            // user aircraft go back on the marketplace
            foreach ($aircraft as $ac) {
                $ac->sale_price = $this->calcAircraftSalePrice->execute($ac);
                $ac->owner_id = null;
                $ac->save();
            }

            // user rentals end
            Rental::where('user_id', $userId)->update(['is_active' => false]);

            // user transaction reset
            DB::table('user_accounts')->where('user_id', $userId)->delete();

            $this->addUserTransaction->execute($userId, TransactionTypes::Bonus, FinancialConsts::WelcomeBonus);
        });
    }
}
