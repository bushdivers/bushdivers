<?php

namespace App\Services\Finance\Loans;

use App\Models\Enums\LoanTerms;
use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Support\Facades\DB;

class ProcessLoanPaymentDate
{
    public function __construct(
        protected AddUserTransaction $addUserTransaction,
        protected RepayLoan $repayLoan
    ) {
    }

    /**
     * The monthly payment date: charges a month's interest from the balance,
     * then takes what is still due by auto-pay. If auto-pay is off or the
     * balance is short, the payment is missed: it joins the arrears and a
     * late fee is added to the loan.
     */
    public function execute(Loan $loan): void
    {
        DB::transaction(function () use ($loan) {
            $interest = round($loan->total_remaining * LoanTerms::APR / 12, 2);
            if ($interest > 0) {
                $loan->total_interest = round($loan->total_interest + $interest, 2);
                $loan->save();
                $this->addUserTransaction->execute($loan->user_id, TransactionTypes::LoanInterest, -$interest);
            }

            $due = $loan->dueAtNextPayment();
            if ($due > 0) {
                $user = User::findOrFail($loan->user_id);
                if ($loan->auto_pay && $user->balance >= $due) {
                    $this->repayLoan->execute($user, $due);
                    // RepayLoan updated its own copy of the loan
                    $loan->refresh();
                } else {
                    $loan->arrears = $due;
                    $loan->missed_payments++;
                    $loan->total_remaining = round($loan->total_remaining + LoanTerms::LATE_FEE, 2);
                }
            }

            $loan->paid_this_period = 0;
            $loan->next_payment_at = now()->addMonthNoOverflow()->startOfMonth();
            $loan->save();
        });
    }
}
