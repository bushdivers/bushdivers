<?php

namespace App\Services\Tours;

use App\Models\Airport;
use App\Models\Enums\AirportRunwaySurface;
use App\Models\Tour;
use App\Models\TourCheckpointUser;
use App\Models\TourUser;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Shapes a tour for the Tours pages. A tour is a start airport and a list
 * of checkpoints; leg N is the hop to checkpoint N (from the start, or the
 * checkpoint before). Pilots may reach a checkpoint in as many flights as
 * they like: progress only counts arriving at the next one.
 *
 * Expects the tour with `startingAirport` and `checkpoints.airport` loaded,
 * and `participants_count` / `completed_count` from withCount.
 */
class DescribeTour
{
    /**
     * The card on the Tours list, with the pilot's own progress when they
     * have joined.
     *
     * @param Collection<int, TourCheckpointUser> $myCheckpoints the pilot's rows for this tour
     * @return array<string, mixed>
     */
    public function summary(Tour $tour, Collection $myCheckpoints): array
    {
        $stops = $this->stops($tour);

        return [
            'id' => $tour->id,
            'title' => $tour->title,
            'description' => $tour->description,
            'region' => $tour->region,
            'difficulty' => $tour->difficulty?->value,
            'tags' => $tour->tags ?? [],
            'airports' => $stops->pluck('identifier')->all(),
            'legs' => $stops->count() - 1,
            'distance' => $this->distance($stops),
            'pilots' => (int) $tour->participants_count,
            'completedBy' => (int) $tour->completed_count,
            'mine' => $myCheckpoints->isEmpty() ? null : [
                'done' => $myCheckpoints->where('is_completed', true)->count(),
                'completed' => $myCheckpoints->every(fn ($c) => $c->is_completed),
            ],
        ];
    }

    /**
     * Everything the tour page shows: the summary plus the route, the
     * at-a-glance figures, eligible aircraft and the ranked pilots.
     *
     * @return array<string, mixed>
     */
    public function details(Tour $tour, int $userId): array
    {
        $tour->loadMissing('aircraft.fleet');
        $stops = $this->stops($tour);
        $pilots = $this->pilots($tour, $userId);
        $myCheckpoints = TourCheckpointUser::where('tour_id', $tour->id)
            ->where('user_id', $userId)
            ->orderBy('section')
            ->get();

        $strips = $stops->filter(fn (Airport $a) => $a->longest_runway_length > 0);
        $shortest = $strips->sortBy('longest_runway_length')->first();
        $highest = $stops->filter(fn (Airport $a) => $a->altitude !== null)->sortByDesc('altitude')->first();

        $me = collect($pilots)->firstWhere('isMe', true);
        $joinedAt = TourUser::where('tour_id', $tour->id)->where('user_id', $userId)->value('created_at');
        $next = $myCheckpoints->search(fn ($c) => !$c->is_completed);

        return [
            'tour' => [
                ...$this->summary($tour, $myCheckpoints),
                'shortestStrip' => $shortest ? ['icao' => $shortest->identifier, 'length' => $shortest->longest_runway_length] : null,
                'highestAirport' => $highest ? ['icao' => $highest->identifier, 'altitude' => $highest->altitude] : null,
            ],
            'stops' => $stops->values()->map(fn (Airport $a, int $i) => [
                'icao' => $a->identifier,
                'name' => $a->name,
                'lat' => (float) $a->lat,
                'lon' => (float) $a->lon,
                'runway' => $a->longest_runway_length,
                'surface' => $a->longest_runway_surface
                    ? (AirportRunwaySurface::tryFrom($a->longest_runway_surface)?->label() ?? $a->longest_runway_surface)
                    : null,
                'altitude' => $a->altitude,
                'distance' => $i === 0 ? null : (int) round($stops[$i - 1]->distanceTo($a)),
            ])->all(),
            'aircraft' => $tour->aircraft
                ->filter(fn ($a) => $a->fleet)
                ->map(fn ($a) => [
                    'id' => $a->fleet->id,
                    'type' => $a->fleet->type,
                    'name' => $a->fleet->name,
                    'manufacturer' => $a->fleet->manufacturer,
                ])
                ->sortBy('name')
                ->values()
                ->all(),
            'pilots' => $pilots,
            'mine' => $me === null ? null : [
                'done' => $me['done'],
                // Leg numbers count from 1; null once every leg is flown.
                'nextLeg' => $next === false ? null : $next + 1,
                'rank' => $me['rank'],
                'joinedAt' => $joinedAt,
            ],
        ];
    }

    /**
     * The start airport, then each checkpoint's airport in order.
     *
     * @return Collection<int, Airport>
     */
    public function stops(Tour $tour): Collection
    {
        return collect([$tour->startingAirport])
            ->concat($tour->checkpoints->sortBy('section')->pluck('airport'))
            ->filter()
            ->values();
    }

    /** @param Collection<int, Airport> $stops */
    protected function distance(Collection $stops): int
    {
        $total = 0.0;
        for ($i = 1; $i < $stops->count(); $i++) {
            $total += $stops[$i - 1]->distanceTo($stops[$i]);
        }

        return (int) round($total);
    }

    /**
     * Everyone on the tour, ranked: most legs flown first; on a tie, whoever
     * flew their last leg first, then whoever joined first.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function pilots(Tour $tour, int $userId): array
    {
        $tour->loadMissing('participants.user');
        $progress = TourCheckpointUser::where('tour_id', $tour->id)
            ->selectRaw('user_id, SUM(is_completed) as done, MAX(completed_at) as last_leg')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        return $tour->participants
            ->filter(fn (TourUser $p) => $p->user)
            ->map(fn (TourUser $p) => [
                'pilotId' => $p->user->pilot_id,
                'name' => $p->user->private_name,
                'done' => (int) ($progress[$p->user_id]->done ?? 0),
                'lastLeg' => isset($progress[$p->user_id]->last_leg)
                    ? Carbon::parse($progress[$p->user_id]->last_leg)->toIso8601String()
                    : null,
                'completed' => (bool) $p->is_completed,
                'isMe' => $p->user_id === $userId,
                'joined' => $p->created_at?->timestamp ?? 0,
            ])
            ->sort(fn ($a, $b) => [$b['done'], $a['lastLeg'] ?? '9999', $a['joined']]
                <=> [$a['done'], $b['lastLeg'] ?? '9999', $b['joined']])
            ->values()
            ->map(function (array $p, int $i) {
                unset($p['joined']);

                return ['rank' => $i + 1, ...$p];
            })
            ->all();
    }
}
