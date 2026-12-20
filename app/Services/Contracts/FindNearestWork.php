<?php

namespace App\Services\Contracts;

use App\Models\Airport;
use App\Models\User;

/**
 * The nearest other airport with contracts waiting, for a pilot who has
 * nothing to carry from where they are.
 */
class FindNearestWork
{
    /** How far to look, in NM. */
    public const RANGE = 500;

    public function __construct(protected GetAvailableContracts $getAvailableContracts)
    {
    }

    /**
     * @return array{airport: array{identifier: string, name: string}, distance: int, contracts: int}|null
     */
    public function execute(Airport $from, User $user): ?array
    {
        $airport = Airport::inRangeOf($from, 1, self::RANGE)
            ->whereIn('id', $this->getAvailableContracts->query($user)->select('dep_airport_id'))
            ->orderBy('distance')
            ->first();

        if (!$airport) {
            return null;
        }

        return [
            'airport' => ['identifier' => $airport->identifier, 'name' => $airport->name],
            'distance' => (int) round($airport->distance),
            'contracts' => $this->getAvailableContracts->query($user)->where('dep_airport_id', $airport->id)->count(),
        ];
    }
}
