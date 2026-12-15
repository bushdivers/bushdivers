<?php

namespace App\Services\Finance\Loans;

use App\Models\Enums\LoanTerms;
use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Support\Facades\DB;

class BorrowMoney
{
    public function __construct(protected AddUserTransaction $addUserTransaction)
    {
    }

    /**
     * Adds the amount to the pilot's loan (starting one if needed) and to their
     * balance, and spreads what they owe over a new monthly payment.
     * Checking the amount against the limit is the caller's job.
     */
    public function execute(User $user, float $amount): Loan
    {
        return DB::transaction(function () use ($user, $amount) {
            $loan = Loan::where('user_id', $user->id)->where('is_paid', false)->lockForUpdate()->first()
                ?? (new Loan())->forceFill([
                    'user_id' => $user->id,
                    'next_payment_at' => now()->addMonthNoOverflow()->startOfMonth(),
                ]);

            $loan->loan_amount = round(($loan->loan_amount ?? 0) + $amount, 2);
            $loan->total_remaining = round(($loan->total_remaining ?? 0) + $amount, 2);
            $loan->monthly_payment = round($loan->total_remaining / LoanTerms::TERM_MONTHS, 2);
            $loan->save();

            $this->addUserTransaction->execute($user->id, TransactionTypes::Loan, $amount);

            return $loan;
        });
    }
}
