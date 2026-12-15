<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\Finance\Loans\CalcCreditLimit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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

    /**
     * Borrowing stays within the credit limit and needs the loan to be up to
     * date; a repayment can't be more than is owed or than the balance holds.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var User $user */
                $user = $this->user();
                $loan = $user->activeLoan;
                $amount = (float) $this->input('loanAmount');

                if ($this->input('transaction') === 'borrow') {
                    if ($loan?->isBehind()) {
                        $validator->errors()->add('loanAmount', 'Make up your missed payments before borrowing more.');
                    } elseif ($amount > ($available = app(CalcCreditLimit::class)->available($user))) {
                        $validator->errors()->add('loanAmount', 'You can borrow up to $'.number_format($available, 2).'.');
                    }

                    return;
                }

                if (! $loan) {
                    $validator->errors()->add('loanAmount', 'You have no loan to repay.');
                } elseif ($amount > $loan->total_remaining) {
                    $validator->errors()->add('loanAmount', 'You owe $'.number_format($loan->total_remaining, 2).'.');
                } elseif ($amount > $user->balance) {
                    $validator->errors()->add('loanAmount', 'Your balance is $'.number_format($user->balance, 2).'.');
                }
            },
        ];
    }
}
