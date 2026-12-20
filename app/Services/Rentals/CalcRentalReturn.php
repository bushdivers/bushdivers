<?php

namespace App\Services\Rentals;

use App\Models\Enums\RentalTerms;
use App\Models\Enums\TransactionTypes;
use App\Models\Rental;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CalcRentalReturn
{
    /**
     * What returning a rental would cost now, on top of the hourly charges
     * already paid after each flight: a top-up to the minimum charge, the
     * late fee, and the drop-off fee away from the rental airport.
     * Rentals from before rental periods have no minimum or late fee.
     *
     * @return array{
     *     flown: float,
     *     lines: list<array{key: string, label: string, amount: float}>,
     *     total: float
     * }
     */
    public function execute(Rental $rental, ?CarbonInterface $now = null): array
    {
        $rental->loadMissing('fleet');
        $now ??= now();
        $rate = (float) $rental->fleet->rental_cost;
        $flown = $this->flownCharges($rental);
        $lines = [];

        if ($rental->started_at) {
            $topUp = round(RentalTerms::MINIMUM_HOURS * $rate - $flown, 2);
            if ($topUp > 0) {
                $lines[] = ['key' => 'minimum', 'label' => 'Minimum charge ('.RentalTerms::MINIMUM_HOURS.' hours)', 'amount' => $topUp];
            }
        }

        $daysLate = $this->daysLate($rental, $now);
        if ($daysLate > 0) {
            $lines[] = [
                'key' => 'late',
                'label' => 'Late return ('.$daysLate.' '.($daysLate === 1 ? 'day' : 'days').')',
                'amount' => round($daysLate * RentalTerms::LATE_FEE_PER_DAY, 2),
            ];
        }

        if ((string) $rental->current_airport_id !== (string) $rental->rental_airport_id) {
            $lines[] = ['key' => 'dropOff', 'label' => 'Drop-off away from the rental airport', 'amount' => round(RentalTerms::DROP_OFF_HOURS * $rate, 2)];
        }

        return [
            'flown' => $flown,
            'lines' => $lines,
            'total' => round(array_sum(array_column($lines, 'amount')), 2),
        ];
    }

    /**
     * Started days past the return date (0 when not late).
     */
    public function daysLate(Rental $rental, CarbonInterface $now): int
    {
        if (!$rental->return_by || $now->lessThanOrEqualTo($rental->return_by)) {
            return 0;
        }

        return (int) ceil($rental->return_by->diffInMinutes($now) / (24 * 60));
    }

    /**
     * The hourly charges paid so far for this rental's flights.
     */
    public function flownCharges(Rental $rental): float
    {
        $charged = DB::table('user_accounts')
            ->join('pireps', 'pireps.id', '=', 'user_accounts.flight_id')
            ->where('user_accounts.user_id', $rental->user_id)
            ->where('user_accounts.type', TransactionTypes::Rental)
            ->where('pireps.is_rental', true)
            ->where('pireps.aircraft_id', $rental->id)
            ->when($rental->started_at, fn ($q) => $q->where('user_accounts.created_at', '>=', $rental->started_at))
            ->sum('user_accounts.total');

        return round(-(float) $charged, 2);
    }
}
