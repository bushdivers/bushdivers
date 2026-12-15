<?php

namespace App\Services\Finance\Loans;

use App\Models\Enums\LoanTerms;
use App\Models\Rank;
use App\Models\User;
use App\Services\Aircraft\CalcOwnedAircraftValue;

class CalcCreditLimit
{
    public function __construct(protected CalcOwnedAircraftValue $calcOwnedAircraftValue)
    {
    }

    /**
     * How much the pilot may owe: a base for their rank plus a share of what
     * their aircraft would sell for. Also what the next rank would raise it to.
     *
     * @return array{limit: float, aircraftValue: float, nextRank: array{name: string, points: int, limit: float}|null}
     */
    public function execute(User $user): array
    {
        $aircraftValue = $this->calcOwnedAircraftValue->execute($user->id);
        $fromAircraft = $aircraftValue * LoanTerms::AIRCRAFT_SHARE;

        $nextRank = Rank::find($user->rank_id + 1);

        return [
            'limit' => round($this->rankLimit($user->rank_id) + $fromAircraft, 2),
            'aircraftValue' => $aircraftValue,
            'nextRank' => $nextRank ? [
                'name' => $nextRank->name,
                'points' => max(0, (int) $nextRank->points - (int) $user->points),
                'limit' => round($this->rankLimit($nextRank->id) + $fromAircraft, 2),
            ] : null,
        ];
    }

    /** What the pilot can borrow now: the limit less what they owe. */
    public function available(User $user): float
    {
        $owed = $user->activeLoan?->total_remaining ?? 0;

        return round(max(0, $this->execute($user)['limit'] - $owed), 2);
    }

    protected function rankLimit(?int $rankId): float
    {
        return LoanTerms::RANK_LIMITS[$rankId] ?? LoanTerms::RANK_LIMITS[1];
    }
}
