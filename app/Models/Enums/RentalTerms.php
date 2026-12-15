<?php

namespace App\Models\Enums;

/**
 * The same terms for every rental.
 */
class RentalTerms
{
    /** How long a rental lasts before it's late. */
    public const PERIOD_DAYS = 3;

    /** Charged on return, per started day late. */
    public const LATE_FEE_PER_DAY = 150.00;

    /** Returning away from the rental airport costs this many hours at the rate. */
    public const DROP_OFF_HOURS = 2.5;

    /** A rental is charged at least this many hours at the rate. */
    public const MINIMUM_HOURS = 2;

    /** A rental this many days late is returned automatically. */
    public const AUTO_RETURN_DAYS_LATE = 7;
}
