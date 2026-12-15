<?php

namespace Tests\Feature\Migrations;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetUpLoansTest extends TestCase
{
    use RefreshDatabase;

    public function test_copies_existing_loans_into_the_loans_table(): void
    {
        $borrower = User::factory()->create(['loan' => 4800]);
        User::factory()->create(['loan' => 0]);
        $migration = require database_path('migrations/2026_12_15_150000_set_up_loans.php');
        $migration->down();

        $migration->up();

        $this->assertSame(1, Loan::count());
        $loan = Loan::first();
        $this->assertSame($borrower->id, $loan->user_id);
        $this->assertSame(4800.0, $loan->total_remaining);
        $this->assertSame(4800.0, $loan->loan_amount);
        $this->assertSame(200.0, $loan->monthly_payment);
        $this->assertTrue($loan->auto_pay);
    }
}
