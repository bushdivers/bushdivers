<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use Carbon\CarbonInterface;

/**
 * An aircraft's condition and the checks it's due, for the My aircraft
 * pages. Uses the same rules as Aircraft::maintenance_status.
 */
class DescribeAircraftHealth
{
    public const HOURS_100 = 100 * 60;

    /** Aircraft at or below this condition can only fly empty (to maintenance). */
    public const MAINTENANCE_CONDITION = 25;

    /**
     * @return array{
     *     condition: float,
     *     needsMaintenance: bool,
     *     annual: array{lastAt: string|null, dueAt: string|null, overdue: bool},
     *     engines: list<array{id: int, number: int, condition: float, minsSince100hr: int, minsSinceTbo: int, tboMins: int}>
     * }
     */
    public function execute(Aircraft $aircraft, ?CarbonInterface $now = null): array
    {
        $aircraft->loadMissing('fleet', 'engines');
        $now ??= now();

        $dueAt = $aircraft->last_inspected_at?->copy()->addYear();
        $condition = (float) $aircraft->total_condition;

        return [
            'condition' => $condition,
            'needsMaintenance' => $aircraft->maintenance_status || $condition <= self::MAINTENANCE_CONDITION,
            'annual' => [
                'lastAt' => $aircraft->last_inspected_at?->toIso8601String(),
                'dueAt' => $dueAt?->toIso8601String(),
                'overdue' => $dueAt !== null && $dueAt->lessThan($now),
            ],
            'engines' => $aircraft->engines
                ->sortBy('engine_no')
                ->map(fn (AircraftEngine $engine) => [
                    'id' => $engine->id,
                    'number' => (int) $engine->engine_no,
                    'condition' => (float) $engine->wear,
                    'minsSince100hr' => (int) $engine->mins_since_100hr,
                    'minsSinceTbo' => (int) $engine->mins_since_tbo,
                    'tboMins' => (int) $aircraft->fleet->tbo_mins,
                ])
                ->values()
                ->all(),
        ];
    }
}
