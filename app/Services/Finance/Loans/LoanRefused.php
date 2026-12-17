<?php

namespace App\Services\Finance\Loans;

use RuntimeException;

/**
 * A borrow or repayment that can't go ahead; the message is shown to the pilot.
 */
class LoanRefused extends RuntimeException
{
}
