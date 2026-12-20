<?php

namespace App\Services\Aircraft;

use App\Models\Enums\TransactionTypes;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What a pilot has been paid for flights (flight pay only, before fees) in
 * aircraft they own or rent, as recorded in their ledger.
 */
class CalcAircraftEarnings
{
    /**
     * Pay for the pilot's flights in their own aircraft and their rentals.
     */
    public function forPilot(int $userId, ?CarbonInterface $since = null): float
    {
        return $this->sum(
            $this->pay($userId, $since)->where(function (Builder $q) use ($userId) {
                $q->where('pireps.is_rental', true)
                    ->orWhereIn('pireps.aircraft_id', DB::table('aircraft')->select('id')->where('owner_id', $userId));
            })
        );
    }

    /**
     * Pay for the pilot's flights in one aircraft (not a rental).
     */
    public function forAircraft(int $userId, int $aircraftId): float
    {
        return $this->sum(
            $this->pay($userId)->where('pireps.is_rental', false)->where('pireps.aircraft_id', $aircraftId)
        );
    }

    private function pay(int $userId, ?CarbonInterface $since = null): Builder
    {
        return DB::table('user_accounts')
            ->join('pireps', 'pireps.id', '=', 'user_accounts.flight_id')
            ->where('user_accounts.user_id', $userId)
            ->where('user_accounts.type', TransactionTypes::FlightPay)
            ->when($since, fn (Builder $q) => $q->where('user_accounts.created_at', '>=', $since));
    }

    private function sum(Builder $query): float
    {
        return round((float) $query->sum('user_accounts.total'), 2);
    }
}
