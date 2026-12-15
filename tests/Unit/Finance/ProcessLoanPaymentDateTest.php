<?php

namespace Tests\Unit\Finance;

use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\AddUserTransaction;
use App\Services\Finance\Loans\ProcessLoanPaymentDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProcessLoanPaymentDateTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-01-01 00:30:00');
        $this->user = User::factory()->create();
    }

    public function test_charges_interest_and_takes_the_payment_by_auto_pay(): void
    {
        $this->giveBalance(5000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 24000, 'monthly_payment' => 1000]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $loan->refresh();
        // 24,000 × 6.5% ÷ 12 = 130
        $this->assertSame(130.0, $loan->total_interest);
        $this->assertSame(23000.0, $loan->total_remaining);
        $this->assertSame(0.0, $loan->paid_this_period);
        $this->assertSame(0, $loan->missed_payments);
        $this->assertSame('2026-02-01', $loan->next_payment_at->toDateString());
        $this->assertDatabaseHas('user_accounts', ['type' => TransactionTypes::LoanInterest, 'total' => -130]);
        $this->assertDatabaseHas('user_accounts', ['type' => TransactionTypes::Loan, 'total' => -1000]);
        $this->assertSame(3870.0, (float) $this->user->balance);
    }

    public function test_repayments_during_the_month_count_towards_the_payment(): void
    {
        $this->giveBalance(5000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 23400, 'monthly_payment' => 1000, 'paid_this_period' => 600]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $this->assertSame(23000.0, $loan->fresh()->total_remaining);
        $this->assertDatabaseHas('user_accounts', ['type' => TransactionTypes::Loan, 'total' => -400]);
    }

    public function test_nothing_more_is_taken_when_the_month_is_already_paid(): void
    {
        $this->giveBalance(5000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 22000, 'monthly_payment' => 1000, 'paid_this_period' => 2000]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $this->assertSame(22000.0, $loan->fresh()->total_remaining);
        $this->assertDatabaseMissing('user_accounts', ['type' => TransactionTypes::Loan]);
    }

    public function test_a_short_balance_misses_the_payment(): void
    {
        $this->giveBalance(500);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 24000, 'monthly_payment' => 1000]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $loan->refresh();
        $this->assertSame(1000.0, $loan->arrears);
        $this->assertSame(1, $loan->missed_payments);
        $this->assertSame(24100.0, $loan->total_remaining);
        $this->assertTrue($loan->isBehind());
        $this->assertDatabaseMissing('user_accounts', ['type' => TransactionTypes::Loan]);
    }

    public function test_auto_pay_off_misses_the_payment(): void
    {
        $this->giveBalance(5000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 24000, 'monthly_payment' => 1000, 'auto_pay' => false]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $this->assertSame(1000.0, $loan->fresh()->arrears);
    }

    public function test_arrears_are_collected_with_the_next_payment(): void
    {
        $this->giveBalance(5000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 24100, 'monthly_payment' => 1000, 'arrears' => 1000, 'missed_payments' => 1]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $loan->refresh();
        $this->assertSame(0.0, $loan->arrears);
        $this->assertSame(22100.0, $loan->total_remaining);
        $this->assertDatabaseHas('user_accounts', ['type' => TransactionTypes::Loan, 'total' => -2000]);
    }

    public function test_missing_again_keeps_the_arrears_whole(): void
    {
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 24100, 'monthly_payment' => 1000, 'arrears' => 1000, 'missed_payments' => 1]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $loan->refresh();
        $this->assertSame(2000.0, $loan->arrears);
        $this->assertSame(2, $loan->missed_payments);
        $this->assertSame(24200.0, $loan->total_remaining);
    }

    public function test_the_last_payment_is_only_what_is_left(): void
    {
        $this->giveBalance(5000);
        $loan = Loan::factory()->for($this->user)->create(['total_remaining' => 300, 'monthly_payment' => 1000]);

        app(ProcessLoanPaymentDate::class)->execute($loan);

        $loan->refresh();
        $this->assertTrue($loan->is_paid);
        $this->assertSame(0.0, $loan->total_remaining);
    }

    public function test_the_command_processes_only_loans_that_are_due(): void
    {
        $this->giveBalance(5000);
        $due = Loan::factory()->for($this->user)->create(['next_payment_at' => '2026-01-01 00:00:00']);
        $notDue = Loan::factory()->create(['next_payment_at' => '2026-02-01 00:00:00']);

        $this->artisan('va:process-loan-payments')->assertSuccessful();

        $this->assertSame('2026-02-01', $due->fresh()->next_payment_at->toDateString());
        $this->assertSame(0.0, $notDue->fresh()->total_interest);
    }

    protected function giveBalance(float $amount): void
    {
        app(AddUserTransaction::class)->execute($this->user->id, TransactionTypes::Bonus, $amount);
    }
}
