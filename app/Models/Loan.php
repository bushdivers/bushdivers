<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pilot's loan. A pilot has at most one that isn't paid.
 *
 * loan_amount: everything borrowed on it; total_remaining: what is owed now;
 * total_interest: interest charged so far; arrears: payments missed and not
 * yet made up; paid_this_period: repaid since the last payment date.
 */
class Loan extends Model
{
    /**
     * @use HasFactory<\Database\Factories\LoanFactory>
     */
    use HasFactory;

    protected $casts = [
        'loan_amount' => 'float',
        'total_interest' => 'float',
        'total_remaining' => 'float',
        'monthly_payment' => 'float',
        'arrears' => 'float',
        'paid_this_period' => 'float',
        'auto_pay' => 'boolean',
        'is_paid' => 'boolean',
        'last_payment_at' => 'datetime',
        'next_payment_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isBehind(): bool
    {
        return $this->arrears > 0;
    }

    /** What is still due at the next payment date, arrears included. */
    public function dueAtNextPayment(): float
    {
        $due = min($this->monthly_payment, $this->total_remaining) - $this->paid_this_period;

        return round(max(0, $due) + $this->arrears, 2);
    }
}
