<?php

namespace Tests\Unit\Finance;

use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\Loans\BorrowMoney;
use App\Services\Finance\Loans\RepayLoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BorrowAndRepayLoanTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-01-15 10:00:00');
        $this->user = User::factory()->create();
    }

    public function test_first_borrow_starts_a_loan_paid_from_next_month(): void
    {
        $loan = app(BorrowMoney::class)->execute($this->user, 12000);

        $this->assertSame(12000.0, $loan->loan_amount);
        $this->assertSame(12000.0, $loan->total_remaining);
        // 12,000 over 24 months
        $this->assertSame(500.0, $loan->monthly_payment);
        $this->assertSame('2026-02-01', $loan->next_payment_at->toDateString());
        $this->assertDatabaseHas('user_accounts', ['user_id' => $this->user->id, 'type' => TransactionTypes::Loan, 'total' => 12000]);
        $this->assertSame(12000.0, (float) $this->user->balance);
    }

    public function test_borrowing_again_adds_to_the_open_loan(): void
    {
        $open = Loan::factory()->for($this->user)->create([
            'loan_amount' => 10000, 'total_remaining' => 6000, 'monthly_payment' => 416.67,
            'next_payment_at' => '2026-02-01',
        ]);

        $loan = app(BorrowMoney::class)->execute($this->user, 1200);

        $this->assertSame($open->id, $loan->id);
        $this->assertSame(1, Loan::count());
        $this->assertSame(11200.0, $loan->loan_amount);
        $this->assertSame(7200.0, $loan->total_remaining);
        $this->assertSame(300.0, $loan->monthly_payment);
        $this->assertSame('2026-02-01', $loan->fresh()->next_payment_at->toDateString());
    }

    public function test_a_paid_off_loan_is_not_reopened(): void
    {
        Loan::factory()->for($this->user)->create(['is_paid' => true, 'loan_amount' => 5000, 'total_remaining' => 0]);

        $loan = app(BorrowMoney::class)->execute($this->user, 2400);

        $this->assertSame(2, Loan::count());
        $this->assertSame(2400.0, $loan->loan_amount);
    }

    public function test_repaying_clears_arrears_first_then_counts_towards_the_month(): void
    {
        $loan = Loan::factory()->for($this->user)->create([
            'total_remaining' => 5000, 'arrears' => 300, 'paid_this_period' => 0,
        ]);

        app(RepayLoan::class)->execute($loan, 500);

        $loan->refresh();
        $this->assertSame(0.0, $loan->arrears);
        $this->assertSame(200.0, $loan->paid_this_period);
        $this->assertSame(4500.0, $loan->total_remaining);
        $this->assertFalse($loan->is_paid);
        $this->assertNotNull($loan->last_payment_at);
        $this->assertDatabaseHas('user_accounts', ['user_id' => $this->user->id, 'type' => TransactionTypes::Loan, 'total' => -500]);
    }

    public function test_a_part_payment_of_arrears_leaves_the_rest_owing(): void
    {
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 5000, 'arrears' => 300, 'paid_this_period' => 0]);

        app(RepayLoan::class)->execute($loan, 100);

        $loan->refresh();
        $this->assertSame(200.0, $loan->arrears);
        $this->assertSame(0.0, $loan->paid_this_period);
    }

    public function test_repaying_everything_closes_the_loan(): void
    {
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 750, 'arrears' => 250]);

        app(RepayLoan::class)->execute($loan, 750);

        $loan->refresh();
        $this->assertTrue($loan->is_paid);
        $this->assertSame(0.0, $loan->total_remaining);
        $this->assertSame(0.0, $loan->arrears);
    }
}
