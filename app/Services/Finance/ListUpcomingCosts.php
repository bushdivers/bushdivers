<?php

namespace App\Services\Finance;

use App\Models\Aircraft;
use App\Models\Enums\LoanTerms;
use App\Models\Enums\MaintenanceCosts;
use App\Models\Enums\RentalTerms;
use App\Models\Loan;
use App\Models\Rental;
use App\Services\Rentals\CalcRentalReturn;

class ListUpcomingCosts
{
    public function __construct(protected CalcRentalReturn $calcRentalReturn)
    {
    }

    /**
     * What the pilot will be charged next, soonest first: the loan payment,
     * rental returns and annual inspections of their aircraft. Amounts other
     * than the loan payment are estimates.
     *
     * @return list<array{date: string, title: string, detail: string, amount: float, estimate: bool}>
     */
    public function execute(int $userId, ?Loan $loan): array
    {
        $items = [];

        if ($loan && $loan->next_payment_at) {
            $interest = round($loan->total_remaining * LoanTerms::APR / 12, 2);
            $items[] = [
                'date' => $loan->next_payment_at->toIso8601String(),
                'title' => 'Loan payment',
                'detail' => ($loan->auto_pay ? 'Auto-pay is on' : 'Auto-pay is off')
                    .' · plus $'.number_format($interest, 2).' interest',
                'amount' => $loan->dueAtNextPayment(),
                'estimate' => false,
            ];
        }

        $rentals = Rental::with('fleet', 'hub')
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->whereNotNull('return_by')
            ->get();
        foreach ($rentals as $rental) {
            $items[] = [
                'date' => $rental->return_by->toIso8601String(),
                'title' => 'Return '.$rental->registration.' rental',
                'detail' => trim(($rental->hub?->identifier ?? '').' · late fee $'.number_format(RentalTerms::LATE_FEE_PER_DAY).'/day after', ' ·'),
                'amount' => $this->calcRentalReturn->execute($rental, $rental->return_by)['total'],
                'estimate' => true,
            ];
        }

        $aircraft = Aircraft::where('owner_id', $userId)->whereNotNull('last_inspected_at')->get();
        foreach ($aircraft as $ac) {
            $due = $ac->last_inspected_at->copy()->addYear();
            $items[] = [
                'date' => $due->toIso8601String(),
                'title' => $ac->registration.' annual inspection',
                'detail' => $due->isPast() ? 'Overdue' : 'Due '.$due->diffForHumans(['parts' => 1]),
                'amount' => MaintenanceCosts::CostAnnual,
                'estimate' => true,
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($a['date'], $b['date']));

        return $items;
    }
}
