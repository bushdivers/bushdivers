<?php

namespace Tests\Feature\Finance;

use App\Models\Enums\TransactionTypes;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyForLoanTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['rank_id' => 1]); // Trainee: $10,000 limit
    }

    public function test_borrowing_starts_a_loan_and_pays_it_into_the_balance(): void
    {
        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 4800, 'transaction' => 'borrow'])
            ->assertSessionHasNoErrors();

        $loan = $this->user->activeLoan()->first();
        $this->assertSame(4800.0, $loan->loan_amount);
        $this->assertSame(4800.0, $loan->total_remaining);
        $this->assertSame(200.0, $loan->monthly_payment);
        $this->assertTrue($loan->auto_pay);
        $this->assertTrue($loan->next_payment_at->equalTo(now()->addMonthNoOverflow()->startOfMonth()));
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id, 'type' => TransactionTypes::Loan, 'total' => 4800,
        ]);
    }

    public function test_borrowing_more_tops_up_the_loan_and_resets_the_payment(): void
    {
        Loan::factory()->for($this->user)->create(['loan_amount' => 2400, 'total_remaining' => 1200, 'monthly_payment' => 100]);

        $this->actingAs($this->user)->post('/loans', ['loanAmount' => 1200, 'transaction' => 'borrow']);

        $loan = $this->user->activeLoan()->first();
        $this->assertSame(3600.0, $loan->loan_amount);
        $this->assertSame(2400.0, $loan->total_remaining);
        $this->assertSame(100.0, $loan->monthly_payment);
        $this->assertSame(1, Loan::count());
    }

    public function test_cannot_borrow_past_the_credit_limit(): void
    {
        Loan::factory()->for($this->user)->create(['total_remaining' => 9000]);

        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 1000.01, 'transaction' => 'borrow'])
            ->assertSessionHasErrors(['loanAmount' => 'You can borrow up to $1,000.00.']);
    }

    public function test_cannot_borrow_while_behind_on_payments(): void
    {
        Loan::factory()->for($this->user)->create(['total_remaining' => 1000, 'arrears' => 50]);

        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 10, 'transaction' => 'borrow'])
            ->assertSessionHasErrors('loanAmount');
    }

    public function test_amount_must_be_positive_and_transaction_known(): void
    {
        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => -500, 'transaction' => 'gift'])
            ->assertSessionHasErrors(['loanAmount', 'transaction']);
        $this->assertDatabaseCount('user_accounts', 0);
    }

    public function test_repaying_takes_it_from_the_balance(): void
    {
        $this->giveBalance(1000);
        Loan::factory()->for($this->user)->create(['total_remaining' => 500]);

        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 200, 'transaction' => 'repay'])
            ->assertSessionHasNoErrors();

        $loan = Loan::first();
        $this->assertSame(300.0, $loan->total_remaining);
        $this->assertSame(200.0, $loan->paid_this_period);
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id, 'type' => TransactionTypes::Loan, 'total' => -200,
        ]);
    }

    public function test_repaying_makes_up_missed_payments_first(): void
    {
        $this->giveBalance(1000);
        Loan::factory()->for($this->user)->create(['total_remaining' => 800, 'arrears' => 150]);

        $this->actingAs($this->user)->post('/loans', ['loanAmount' => 200, 'transaction' => 'repay']);

        $loan = Loan::first();
        $this->assertSame(0.0, $loan->arrears);
        $this->assertSame(50.0, $loan->paid_this_period);
        $this->assertFalse($loan->isBehind());
    }

    public function test_repaying_everything_closes_the_loan(): void
    {
        $this->giveBalance(1000);
        Loan::factory()->for($this->user)->create(['total_remaining' => 500]);

        $this->actingAs($this->user)->post('/loans', ['loanAmount' => 500, 'transaction' => 'repay']);

        $this->assertTrue(Loan::first()->is_paid);
        $this->assertNull($this->user->activeLoan()->first());
    }

    public function test_cannot_repay_more_than_owed_or_than_the_balance(): void
    {
        $this->giveBalance(300);
        Loan::factory()->for($this->user)->create(['total_remaining' => 500]);

        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 600, 'transaction' => 'repay'])
            ->assertSessionHasErrors(['loanAmount' => 'You owe $500.00.']);
        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 400, 'transaction' => 'repay'])
            ->assertSessionHasErrors(['loanAmount' => 'Your balance is $300.00.']);
    }

    public function test_cannot_repay_without_a_loan(): void
    {
        $this->giveBalance(300);

        $this->actingAs($this->user)
            ->post('/loans', ['loanAmount' => 100, 'transaction' => 'repay'])
            ->assertSessionHasErrors('loanAmount');
    }

    public function test_auto_pay_can_be_turned_off(): void
    {
        Loan::factory()->for($this->user)->create();

        $this->actingAs($this->user)
            ->patch('/loans/auto-pay', ['autoPay' => false])
            ->assertRedirect();

        $this->assertFalse(Loan::first()->auto_pay);
    }

    public function test_auto_pay_needs_a_loan(): void
    {
        $this->actingAs($this->user)
            ->patch('/loans/auto-pay', ['autoPay' => false])
            ->assertNotFound();
    }

    protected function giveBalance(float $amount): void
    {
        app(AddUserTransaction::class)->execute($this->user->id, TransactionTypes::Bonus, $amount);
    }
}
