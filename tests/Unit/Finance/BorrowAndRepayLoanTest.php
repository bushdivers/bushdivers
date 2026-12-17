<?php

namespace Tests\Unit\Finance;

use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\AddUserTransaction;
use App\Services\Finance\Loans\BorrowMoney;
use App\Services\Finance\Loans\LoanRefused;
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
        $this->user = User::factory()->create(['rank_id' => 2]); // Second Officer: $25,000 limit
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
        $this->giveBalance(1000);
        $loan = Loan::factory()->for($this->user)->create([
            'total_remaining' => 5000, 'arrears' => 300, 'paid_this_period' => 0,
        ]);

        app(RepayLoan::class)->execute($this->user, 500);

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
        $this->giveBalance(1000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 5000, 'arrears' => 300, 'paid_this_period' => 0]);

        app(RepayLoan::class)->execute($this->user, 100);

        $loan->refresh();
        $this->assertSame(200.0, $loan->arrears);
        $this->assertSame(0.0, $loan->paid_this_period);
    }

    public function test_repaying_everything_closes_the_loan(): void
    {
        $this->giveBalance(1000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 750, 'arrears' => 250]);

        app(RepayLoan::class)->execute($this->user, 750);

        $loan->refresh();
        $this->assertTrue($loan->is_paid);
        $this->assertSame(0.0, $loan->total_remaining);
        $this->assertSame(0.0, $loan->arrears);
    }

    public function test_borrowing_is_checked_against_the_limit_again_when_it_runs(): void
    {
        app(BorrowMoney::class)->execute($this->user, 25000);

        $this->expectException(LoanRefused::class);
        app(BorrowMoney::class)->execute($this->user, 1);
    }

    public function test_a_second_borrow_cannot_go_past_the_limit_or_open_a_second_loan(): void
    {
        app(BorrowMoney::class)->execute($this->user, 20000);

        try {
            app(BorrowMoney::class)->execute($this->user, 20000);
            $this->fail('The second borrow should be refused');
        } catch (LoanRefused) {
        }

        $this->assertSame(1, Loan::count());
        $this->assertSame(20000.0, (float) $this->user->balance);
    }

    public function test_repaying_twice_cannot_pay_more_than_is_owed(): void
    {
        $this->giveBalance(2000);
        Loan::factory()->for($this->user)->create(['total_remaining' => 1000]);

        app(RepayLoan::class)->execute($this->user, 1000);

        try {
            app(RepayLoan::class)->execute($this->user, 1000);
            $this->fail('The second repayment should be refused');
        } catch (LoanRefused) {
        }

        $this->assertSame(1000.0, (float) $this->user->balance);
    }

    public function test_repaying_more_than_the_balance_is_refused(): void
    {
        $this->giveBalance(100);
        Loan::factory()->for($this->user)->create(['total_remaining' => 1000]);

        $this->expectException(LoanRefused::class);
        app(RepayLoan::class)->execute($this->user, 200);
    }

    protected function giveBalance(float $amount): void
    {
        app(AddUserTransaction::class)->execute($this->user->id, TransactionTypes::Bonus, $amount);
    }
}
