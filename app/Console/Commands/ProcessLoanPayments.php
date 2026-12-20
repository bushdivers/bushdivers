<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Services\Finance\Loans\ProcessLoanPaymentDate;
use Illuminate\Console\Command;

class ProcessLoanPayments extends Command
{
    protected $signature = 'va:process-loan-payments';

    protected $description = 'Charge interest and take monthly payments on loans whose payment date has come';

    public function handle(ProcessLoanPaymentDate $processLoanPaymentDate): int
    {
        $loans = Loan::where('is_paid', false)
            ->where('next_payment_at', '<=', now())
            ->get();

        foreach ($loans as $loan) {
            $processLoanPaymentDate->execute($loan);
        }

        $this->info('Processed '.$loans->count().' loan payments');

        return self::SUCCESS;
    }
}
