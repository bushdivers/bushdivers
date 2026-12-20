<?php

namespace App\Models\Enums;

/**
 * The same loan terms for every pilot.
 */
class LoanTerms
{
    public const APR = 0.065;

    /** The monthly payment is what is owed spread over this many months. */
    public const TERM_MONTHS = 24;

    /** Added to the loan when a monthly payment is missed. */
    public const LATE_FEE = 100.00;

    /** Share of the owned aircraft's sale value added to the credit limit. */
    public const AIRCRAFT_SHARE = 0.25;

    /** Credit limit for each rank, by rank id. */
    public const RANK_LIMITS = [
        1 => 10000.00,  // Trainee
        2 => 25000.00,  // Second Officer
        3 => 50000.00,  // First Officer
        4 => 100000.00, // Captain
        5 => 140000.00, // Senior Captain
    ];
}
