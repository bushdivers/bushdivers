<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Enums\LoanTerms;
use App\Models\User;
use App\Services\Finance\ListUpcomingCosts;
use App\Services\Finance\PilotLedger;
use App\Services\Finance\Loans\CalcCreditLimit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowUserFinancesController extends Controller
{
    public const PER_PAGE = 25;

    /** Days of balance history the chart can show. */
    public const HISTORY_DAYS = 365;

    public function __construct(
        protected PilotLedger $ledger,
        protected CalcCreditLimit $calcCreditLimit,
        protected ListUpcomingCosts $listUpcomingCosts
    ) {
    }

    /**
     * The pilot's money: balance, loan and credit, net worth, what's coming
     * up, and their transactions. The chart and this month's breakdown are
     * deferred; transactions load as the pilot scrolls.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $loan = $user->activeLoan;
        $credit = $this->calcCreditLimit->execute($user);
        $balance = round((float) $user->balance, 2);
        $owed = $loan?->total_remaining ?? 0.0;
        $filter = in_array($request->query('filter'), PilotLedger::FILTERS, true) ? $request->query('filter') : 'all';

        return Inertia::render('Crew/MyFinances', [
            'summary' => [
                'balance' => $balance,
                'change30Days' => $this->ledger->changeOver($user->id, 30),
                'netWorth' => round($balance + $credit['aircraftValue'] - $owed, 2),
            ],
            'credit' => [
                'limit' => $credit['limit'],
                'owed' => $owed,
                'available' => round(max(0, $credit['limit'] - $owed), 2),
                'nextRank' => $credit['nextRank'],
            ],
            'terms' => [
                'apr' => LoanTerms::APR,
                'termMonths' => LoanTerms::TERM_MONTHS,
                'lateFee' => LoanTerms::LATE_FEE,
            ],
            'loan' => $loan ? [
                'borrowed' => $loan->loan_amount,
                'owed' => $loan->total_remaining,
                'monthlyPayment' => $loan->monthly_payment,
                'nextPaymentAt' => $loan->next_payment_at?->toIso8601String(),
                'dueAtNextPayment' => $loan->dueAtNextPayment(),
                'interestSoFar' => $loan->total_interest,
                'autoPay' => $loan->auto_pay,
                'arrears' => $loan->arrears,
                'paidOffBy' => $this->paidOffBy($loan->total_remaining, $loan->monthly_payment, $loan->next_payment_at),
            ] : null,
            'comingUp' => $this->listUpcomingCosts->execute($user->id, $loan),
            'filter' => $filter,
            'transactionCount' => $this->ledger->transactions($user->id, $filter)->count(),
            'transactions' => Inertia::scroll(function () use ($user, $filter) {
                $page = $this->ledger->transactions($user->id, $filter)->paginate(self::PER_PAGE);

                return $page->setCollection($this->ledger->describe($page->getCollection()));
            }),
            'history' => Inertia::defer(fn () => $this->ledger->dailyBalances($user->id, self::HISTORY_DAYS), 'charts'),
            'month' => Inertia::defer(fn () => $this->ledger->month($user->id), 'charts'),
        ]);
    }

    /** The month of the last payment at the current rate, or null when nothing is paid. */
    protected function paidOffBy(float $owed, float $payment, ?\DateTimeInterface $next): ?string
    {
        if ($owed <= 0 || $payment <= 0 || ! $next) {
            return null;
        }

        return now()->parse($next)->addMonthsNoOverflow((int) ceil($owed / $payment) - 1)->toIso8601String();
    }
}
