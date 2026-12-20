<?php

namespace App\Services\Pireps;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\PirepStatus;
use Carbon\CarbonInterface;
use Location\Coordinate;

/**
 * Works out where a live flight is up to, for the live map: its phase,
 * distance flown and to go, progress and ETA.
 *
 * Phase: on the ground the tracker's state is used as is. In the air the
 * tracker only reports "departed" or "cruise", so climb and descent are
 * read from the vertical speed (beyond ±300 fpm).
 */
class LiveFlightProgress
{
    public const CLIMB_DESCENT_FPM = 300;

    /** Below this ground speed (knots) there's no sensible ETA. */
    public const MIN_ETA_SPEED_KTS = 30;

    /**
     * @return array{phase: string, flownNm: float, toGoNm: float, progress: float, etaAt: ?CarbonInterface}
     */
    public function execute(
        int $state,
        int $status,
        Airport $departure,
        Airport $arrival,
        ?Coordinate $position,
        ?float $verticalSpeed,
        ?float $groundSpeed,
        CarbonInterface $now,
    ): array {
        $phase = $this->phase($state, $status, $verticalSpeed);

        if ($position === null) {
            // Not started yet: the aircraft is at the departure airport.
            $flown = 0.0;
            $toGo = $departure->distanceTo($arrival);
        } else {
            $flown = $departure->distanceTo($position);
            $toGo = $arrival->distanceTo($position);
        }

        if ($phase === 'landed') {
            $progress = 1.0;
        } elseif ($flown + $toGo > 0) {
            $progress = round($flown / ($flown + $toGo), 3);
        } else {
            $progress = 0.0;
        }

        $airborne = in_array($phase, ['climb', 'cruise', 'descent'], true);
        $etaAt = $airborne && $groundSpeed !== null && $groundSpeed >= self::MIN_ETA_SPEED_KTS
            ? $now->copy()->addMinutes((int) round($toGo / $groundSpeed * 60))
            : null;

        return [
            'phase' => $phase,
            'flownNm' => round($flown),
            'toGoNm' => round($toGo),
            'progress' => $progress,
            'etaAt' => $etaAt,
        ];
    }

    public function phase(int $state, int $status, ?float $verticalSpeed): string
    {
        if ($state === PirepState::DISPATCH) {
            return 'dispatched';
        }

        return match ($status) {
            PirepStatus::DEPARTED, PirepStatus::CRUISE => match (true) {
                ($verticalSpeed ?? 0) > self::CLIMB_DESCENT_FPM => 'climb',
                ($verticalSpeed ?? 0) < -self::CLIMB_DESCENT_FPM => 'descent',
                default => 'cruise',
            },
            PirepStatus::LANDED, PirepStatus::ARRIVED => 'landed',
            default => 'boarding',
        };
    }
}
