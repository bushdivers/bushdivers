<?php

namespace App\Services\Aircraft;

use RuntimeException;

/**
 * A purchase that can't go ahead; the message is shown to the buyer.
 */
class PurchaseRefused extends RuntimeException
{
}
