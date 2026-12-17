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
    public function __construct(
        protected AddUserTransaction $addUserTransaction,
        protected CalcCreditLimit $calcCreditLimit
    ) {
    }

    /**
     * Adds the amount to the pilot's loan (starting one if needed) and to their
     * balance, and spreads what they owe over a new monthly payment.
     * The pilot is locked while the limit is checked, so two requests at once
     * can't both borrow the same credit. Throws LoanRefused.
     */
    public function execute(User $user, float $amount): Loan
    {
        return DB::transaction(function () use ($user, $amount) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $loan = $user->activeLoan()->first();

            if ($loan?->isBehind()) {
                throw new LoanRefused('Make up your missed payments before borrowing more.');
            }
            if ($amount > ($available = $this->calcCreditLimit->available($user))) {
                throw new LoanRefused('You can borrow up to $'.number_format($available, 2).'.');
            }

            $loan ??= (new Loan())->forceFill([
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
