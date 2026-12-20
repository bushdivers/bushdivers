<?php

namespace App\Services\Finance\Loans;

use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Support\Facades\DB;

class RepayLoan
{
    public function __construct(protected AddUserTransaction $addUserTransaction)
    {
    }

    /**
     * Pays the amount off the pilot's loan from their balance. It makes up
     * missed payments first, then counts towards this month's payment.
     * The pilot is locked while the amount is checked against what is owed
     * and the balance, so a double submit can't pay twice. Throws LoanRefused.
     */
    public function execute(User $user, float $amount): Loan
    {
        return DB::transaction(function () use ($user, $amount) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $loan = $user->activeLoan()->first();

            if (! $loan) {
                throw new LoanRefused('You have no loan to repay.');
            }
            if ($amount > $loan->total_remaining) {
                throw new LoanRefused('You owe $'.number_format($loan->total_remaining, 2).'.');
            }
            if ($amount > $user->balance) {
                throw new LoanRefused('Your balance is $'.number_format($user->balance, 2).'.');
            }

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

            $this->addUserTransaction->execute($user->id, TransactionTypes::Loan, -$amount);

            return $loan;
        });
    }
}
