<?php

namespace App\Http\Controllers\Loans;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoanRequest;
use App\Services\Finance\Loans\BorrowMoney;
use App\Services\Finance\Loans\LoanRefused;
use App\Services\Finance\Loans\RepayLoan;
use Illuminate\Http\RedirectResponse;

class ApplyForLoanController extends Controller
{
    /**
     * Borrow money or repay some of the loan.
     */
    public function __invoke(LoanRequest $request, BorrowMoney $borrowMoney, RepayLoan $repayLoan): RedirectResponse
    {
        $amount = round((float) $request->validated('loanAmount'), 2);

        try {
            if ($request->validated('transaction') === 'borrow') {
                $borrowMoney->execute($request->user(), $amount);

                return redirect()->back()->with(['success' => 'Loan amount added to balance']);
            }

            $repayLoan->execute($request->user(), $amount);
        } catch (LoanRefused $e) {
            return redirect()->back()->withErrors(['loanAmount' => $e->getMessage()]);
        }

        return redirect()->back()->with(['success' => 'Loan amount repaid']);
    }
}
