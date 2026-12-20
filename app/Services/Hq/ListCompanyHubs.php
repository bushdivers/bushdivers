<?php

namespace App\Services\Hq;

use App\Models\Airport;
use App\Models\Enums\AirportRunwaySurface;
use App\Models\User;
use App\Services\Contracts\GetAvailableContracts;
use App\Services\Weather\GetMetarForAirport;
use Illuminate\Support\Collection;

/**
 * The company's hubs for Bush Divers HQ: the airport, its runway and fuel,
 * the fleet based there and the contracts the pilot could take from it.
 */
class ListCompanyHubs
{
    public function __construct(
        protected GetMetarForAirport $getMetarForAirport,
        protected GetAvailableContracts $getAvailableContracts
    ) {
    }

    /** @return Collection<int, Airport> */
    public function airports(): Collection
    {
        return Airport::hub()->orderBy('identifier')->get();
    }

    /**
     * @param  list<array<string, mixed>>  $fleet  from ListCompanyFleet
     * @return list<array{
     *     icao: string, name: string, location: string|null, country: string|null,
     *     runway: array{length: int|null, surface: string|null},
     *     avgas: bool, jetFuel: bool,
     *     aircraft: int, onGround: int, types: list<string>, openContracts: int
     * }>
     */
    public function execute(array $fleet, User $user): array
    {
        $airports = $this->airports();
        $fleet = collect($fleet);

        $contracts = $this->getAvailableContracts->query($user)
            ->whereIn('dep_airport_id', $airports->pluck('id'))
            ->selectRaw('dep_airport_id, COUNT(*) as open')
            ->groupBy('dep_airport_id')
            ->pluck('open', 'dep_airport_id');

        return $airports->map(function (Airport $hub) use ($fleet, $contracts) {
            $based = $fleet->where('hub', $hub->identifier);

            return [
                'icao' => $hub->identifier,
                'name' => $hub->name,
                'location' => $hub->location,
                'country' => $hub->country,
                'runway' => [
                    'length' => $hub->longest_runway_length ? (int) $hub->longest_runway_length : null,
                    'surface' => AirportRunwaySurface::tryFrom((string) $hub->longest_runway_surface)?->label(),
                ],
                'avgas' => (bool) $hub->has_avgas,
                'jetFuel' => (bool) $hub->has_jetfuel,
                'aircraft' => $based->count(),
                'onGround' => $based->where('location', $hub->identifier)
                    ->whereNotIn('status', ['flying'])->count(),
                'types' => $based->pluck('name')->unique()->sort()->values()->all(),
                'openContracts' => (int) ($contracts[$hub->id] ?? 0),
            ];
        })->all();
    }

    /**
     * The latest weather at each hub, by ICAO; null where there's no report.
     *
     * @return array<string, array{tempC: float|null, windDegrees: int|null, windKts: int|null, gustKts: int|null, flightCategory: string|null}|null>
     */
    public function weather(): array
    {
        return $this->airports()->mapWithKeys(function (Airport $hub) {
            $metar = $this->getMetarForAirport->getPrimaryMetar($hub);

            return [$hub->identifier => $metar ? [
                'tempC' => $metar['temperature']['celsius'] ?? null,
                'windDegrees' => $metar['wind']['degrees'] ?? null,
                'windKts' => $metar['wind']['speed_kts'] ?? null,
                'gustKts' => $metar['wind']['gust_kts'] ?? null,
                'flightCategory' => $metar['flight_category'] ?? null,
            ] : null];
        })->all();
    }
}
