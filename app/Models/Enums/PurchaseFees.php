<?php

namespace App\Models\Enums;

/**
 * Fees on top of an aircraft's price when buying it. Fleet purchases by
 * an admin pay them too.
 */
class PurchaseFees
{
    /** Registration and transfer of title, new or used. */
    public const REGISTRATION = 1250;

    /** Used only: painting and filing a new registration. */
    public const RE_REGISTRATION = 250;

    /** Used only, optional: counts as the annual inspection. */
    public const INSPECTION = 900;
}
