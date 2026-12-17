<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The limit, arrears and balance rules are checked by BorrowMoney and
 * RepayLoan, under a lock, so they hold when two requests arrive at once.
 */
class LoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'transaction' => ['required', 'in:borrow,repay'],
            'loanAmount' => ['required', 'numeric', 'min:1', 'decimal:0,2'],
        ];
    }
}
