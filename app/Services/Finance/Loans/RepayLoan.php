<?php

namespace App\Services\Finance\Loans;

use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Support\Facades\DB;

class RepayLoan
{
    public function __construct(protected AddUserTransaction $addUserTransaction)
    {
    }

    /**
     * Pays the amount off the loan from the pilot's balance. It makes up
     * missed payments first, then counts towards this month's payment.
     * Checking the amount against what is owed and the balance is the caller's job.
     */
    public function execute(Loan $loan, float $amount): void
    {
        DB::transaction(function () use ($loan, $amount) {
            $loan->refresh();

            $towardsArrears = min($amount, $loan->arrears);
            $loan->arrears = round($loan->arrears - $towardsArrears, 2);
            $loan->paid_this_period = round($loan->paid_this_period + $amount - $towardsArrears, 2);
            $loan->total_remaining = round($loan->total_remaining - $amount, 2);
            $loan->last_payment_at = now();

            if ($loan->total_remaining <= 0) {
                $loan->total_remaining = 0;
                $loan->arrears = 0;
                $loan->is_paid = true;
            }

            $loan->save();

            $this->addUserTransaction->execute($loan->user_id, TransactionTypes::Loan, -$amount);
        });
    }
}
