<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    protected $model = Loan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'loan_amount' => 24000,
            'total_interest' => 0,
            'total_remaining' => 24000,
            'term_months' => 24,
            'term_remaining' => 24,
            'monthly_payment' => 1000,
            'missed_payments' => 0,
            'auto_pay' => true,
            'arrears' => 0,
            'paid_this_period' => 0,
            'next_payment_at' => now()->addMonthNoOverflow()->startOfMonth(),
            'is_paid' => false,
        ];
    }
}
