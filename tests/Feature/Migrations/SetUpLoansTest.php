<?php

namespace Tests\Feature\Migrations;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SetUpLoansTest extends TestCase
{
    use RefreshDatabase;

    public function test_copies_existing_loans_into_the_loans_table(): void
    {
        Carbon::setTestNow('2026-12-20 10:00:00');
        $borrower = User::factory()->create(['loan' => 4800]);
        User::factory()->create(['loan' => 0]);
        $migration = require database_path('migrations/2026_12_15_150000_set_up_loans.php');
        $migration->down();
        $legacy = User::factory()->create(['loan' => 0]);
        DB::table('loans')->insert([
            'user_id' => $legacy->id, 'loan_amount' => 5000, 'total_interest' => 100,
            'total_remaining' => 2500, 'term_months' => 12, 'term_remaining' => 6,
            'monthly_payment' => 430, 'missed_payments' => 0, 'is_paid' => false,
            'created_at' => '2022-11-10 10:00:00', 'updated_at' => '2022-11-10 10:00:00',
        ]);

        $migration->up();

        // The 2022 loan is kept as history, marked paid.
        $this->assertSame(2, Loan::count());
        $this->assertTrue(Loan::where('user_id', $legacy->id)->sole()->is_paid);
        $this->assertNull($legacy->activeLoan()->first());

        $loan = $borrower->activeLoan()->sole();
        $this->assertSame($borrower->id, $loan->user_id);
        $this->assertSame(4800.0, $loan->total_remaining);
        $this->assertSame(4800.0, $loan->loan_amount);
        $this->assertSame(200.0, $loan->monthly_payment);
        $this->assertTrue($loan->auto_pay);
        // A grace month: no payment on 1 Jan, the first is on 1 Feb.
        $this->assertSame('2027-02-01', $loan->next_payment_at->toDateString());

        // Rolling back removes only the new loans.
        $migration->down();
        $this->assertSame(1, Loan::count());
        $this->assertSame($legacy->id, Loan::first()->user_id);
    }
}
