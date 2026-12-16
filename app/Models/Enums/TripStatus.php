<?php

namespace App\Models\Enums;

/**
 * Where a trip is: being planned, being flown (from its first dispatched
 * leg), or done (its last leg's pirep accepted).
 */
enum TripStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
}
