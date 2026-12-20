<?php

namespace App\Services\Pireps;

use App\Models\Enums\DistanceConsts;
use App\Models\FlightLog;
use App\Models\Pirep;
use Illuminate\Support\Collection;

/**
 * A short, plain-English account of how a flight went, built from what is
 * stored: the route against the direct line, cruise level, fuel against the
 * plan, the final approach and the touchdown. Rules only; no guessing at
 * terrain or place names.
 *
 * Expects the pirep with depAirport and arrAirport loaded.
 */
class DescribeFlight
{
    /** Landing bands by touchdown rate (fpm), for display only. */
    public const BUTTER_BELOW = 200;
    public const SMOOTH_BELOW = 400;
    public const FIRM_BELOW = 600;

    /** A bank beyond this at touchdown is probably a tracker reading. */
    public const UNUSUAL_BANK = 15;

    /** How close to the destination counts as the final approach, in nm. */
    public const FINAL_APPROACH_NM = 3;

    /** A descent on final steeper than this (fpm) is called out. */
    public const STEEP_FINAL = 1000;

    /**
     * @param  Collection<int, FlightLog>  $logs  in time order
     * @return array{route: list<string>, landing: list<string>, band: ?string}
     */
    public function execute(Pirep $pirep, Collection $logs): array
    {
        return [
            'route' => $this->route($pirep, $logs),
            'landing' => $this->landing($pirep, $logs),
            'band' => self::band($pirep->landing_rate),
        ];
    }

    public static function band(float|string|null $rate): ?string
    {
        if ($rate === null) {
            return null;
        }
        $rate = abs((float) $rate);

        return match (true) {
            $rate < self::BUTTER_BELOW => 'Butter',
            $rate < self::SMOOTH_BELOW => 'Smooth',
            $rate < self::FIRM_BELOW => 'Firm',
            default => 'Hard',
        };
    }

    /** @return list<string> */
    protected function route(Pirep $pirep, Collection $logs): array
    {
        $dep = $pirep->depAirport;
        $arr = $pirep->arrAirport;
        $lines = [];

        $direct = $this->distance((float) $dep->lat, (float) $dep->lon, (float) $arr->lat, (float) $arr->lon);
        $flown = (float) $pirep->distance;
        if ($direct >= 1 && $flown > 0) {
            $extra = (int) round(($flown - $direct) / $direct * 100);
            $lines[] = abs($extra) < 3
                ? sprintf('Flew %s nm, close to the %s nm direct line.', number_format($flown), number_format($direct))
                : sprintf('Flew %s nm against %s nm direct (%+d%%).', number_format($flown), number_format($direct), $extra);
        }

        if ($logs->isNotEmpty() && $direct >= 1) {
            [$offset, $side] = $this->furthestOffTrack($logs, $dep, $arr);
            if ($offset >= 2) {
                $lines[] = sprintf('Strayed up to %s nm %s of the direct line.', number_format($offset), $side);
            }

            $cruise = (int) $logs->max('altitude');
            if ($cruise > 0) {
                $lines[] = sprintf('Highest altitude %s ft.', number_format(round($cruise / 100) * 100));
            }
        }

        $used = (float) $pirep->fuel_used;
        $planned = (float) $pirep->planned_fuel;
        if ($used > 0 && $planned > 0) {
            $lines[] = sprintf(
                'Used %s gal of fuel against %s gal planned.',
                number_format($used, 1),
                number_format($planned, 1)
            );
        }

        return $lines;
    }

    /** @return list<string> */
    protected function landing(Pirep $pirep, Collection $logs): array
    {
        $lines = [];
        $arr = $pirep->arrAirport;

        // Airborne and descending; leaves out the touchdown and taxi samples.
        $final = $logs->filter(fn (FlightLog $log) => (float) $log->vs < -100
            && (int) $log->ground_speed > 40
            && $this->distance((float) $log->lat, (float) $log->lon, (float) $arr->lat, (float) $arr->lon) <= self::FINAL_APPROACH_NM);
        if ($final->count() >= 3) {
            $rates = $final->map(fn (FlightLog $log) => abs((float) $log->vs));
            $lines[] = sprintf(
                'On the last %d nm the descent averaged %s fpm, steepest %s fpm%s.',
                self::FINAL_APPROACH_NM,
                number_format($rates->avg()),
                number_format($rates->max()),
                $rates->max() > self::STEEP_FINAL ? ', steep for a final approach' : ''
            );
        }

        $band = self::band($pirep->landing_rate);
        if ($band !== null && (float) $pirep->landing_rate != 0) {
            $lines[] = sprintf('%s touchdown at %s fpm.', $band, number_format(abs((float) $pirep->landing_rate)));
        }

        // The sim reports pitch as negative when the nose is up.
        if ($pirep->landing_pitch !== null && (float) $pirep->landing_pitch > 0.5) {
            $lines[] = sprintf('Touched down %s° nose down; a flare that raises the nose spares the gear.', number_format((float) $pirep->landing_pitch, 1));
        }

        if ($pirep->landing_bank !== null && abs((float) $pirep->landing_bank) > self::UNUSUAL_BANK) {
            $lines[] = sprintf(
                'A bank of %s° is unusual at touchdown; it may be a tracker reading.',
                number_format(abs((float) $pirep->landing_bank), 1)
            );
        }

        if ($pirep->landing_lat !== null && $pirep->landing_lon !== null) {
            $away = $this->distance((float) $pirep->landing_lat, (float) $pirep->landing_lon, (float) $arr->lat, (float) $arr->lon);
            if ($away >= 1) {
                $lines[] = sprintf('Touched down %s nm from %s.', number_format($away, 1), $arr->identifier);
            }
        }

        return $lines;
    }

    /**
     * The largest cross-track distance from the direct line, in nm, and
     * which side of it ('left' or 'right', looking along the route).
     *
     * @return array{0: float, 1: string}
     */
    protected function furthestOffTrack(Collection $logs, object $dep, object $arr): array
    {
        $best = 0.0;
        $side = 'left';
        $routeBearing = $this->bearing((float) $dep->lat, (float) $dep->lon, (float) $arr->lat, (float) $arr->lon);
        foreach ($logs as $log) {
            $d13 = $this->distance((float) $dep->lat, (float) $dep->lon, (float) $log->lat, (float) $log->lon) / DistanceConsts::EarthRadius;
            $θ13 = $this->bearing((float) $dep->lat, (float) $dep->lon, (float) $log->lat, (float) $log->lon);
            $xtd = asin(sin($d13) * sin(deg2rad($θ13 - $routeBearing))) * DistanceConsts::EarthRadius;
            if (abs($xtd) > $best) {
                $best = abs($xtd);
                $side = $xtd > 0 ? 'right' : 'left';
            }
        }

        return [round($best), $side];
    }

    protected function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $φ1 = deg2rad($lat1);
        $φ2 = deg2rad($lat2);
        $h = sin(($φ2 - $φ1) / 2) ** 2 + cos($φ1) * cos($φ2) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 2 * DistanceConsts::EarthRadius * asin(min(1, sqrt($h)));
    }

    protected function bearing(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $φ1 = deg2rad($lat1);
        $φ2 = deg2rad($lat2);
        $Δλ = deg2rad($lon2 - $lon1);

        return rad2deg(atan2(sin($Δλ) * cos($φ2), cos($φ1) * sin($φ2) - sin($φ1) * cos($φ2) * cos($Δλ)));
    }
}
