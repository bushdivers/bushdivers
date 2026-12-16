<?php

namespace App\Models\Enums;

/**
 * Where a trip is: being built (draft), finalised and ready to fly
 * (planned), being flown (from its first dispatched leg), or done (its last
 * leg filed). A pilot has at most one trip planned or being flown.
 */
enum TripStatus: string
{
    case DRAFT = 'draft';
    case PLANNED = 'planned';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';

    /**
     * Planned or being flown: the trip Home leads with.
     *
     * @return list<self>
     */
    public static function current(): array
    {
        return [self::PLANNED, self::ACTIVE];
    }
}
