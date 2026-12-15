<?php

namespace App\Http\Controllers\Admin\Tours;

use App\Http\Controllers\Controller;
use App\Models\Enums\TourDifficulty;
use App\Models\Fleet;
use App\Models\Tour;
use App\Models\TourAircraft;
use App\Models\TourCheckpoint;
use Inertia\Inertia;
use Inertia\Response;

class ShowTourDetailController extends Controller
{
    /** A tour's details, its checkpoints in order and the aircraft types allowed. */
    public function __invoke(int $id): Response
    {
        $tour = Tour::with('aircraft.fleet', 'checkpoints.airport', 'startingAirport')
            ->withCount('participants')
            ->findOrFail($id);

        return Inertia::render('Admin/TourDetail', [
            'tour' => [
                'id' => $tour->id,
                'title' => $tour->title,
                'description' => $tour->description,
                'start' => $tour->startingAirport?->identifier,
                'startName' => $tour->startingAirport?->name,
                'region' => $tour->region,
                'difficulty' => $tour->difficulty?->value,
                'tags' => $tour->tags ?? [],
                'published' => (bool) $tour->is_published,
                'pilots' => (int) $tour->participants_count,
                'checkpoints' => $tour->checkpoints->sortBy('section')->values()->map(fn (TourCheckpoint $c) => [
                    'id' => $c->id,
                    'section' => (int) $c->section,
                    'identifier' => $c->airport?->identifier,
                    'name' => $c->airport?->name,
                ]),
                'aircraft' => $tour->aircraft->filter(fn (TourAircraft $a) => $a->fleet)->values()->map(fn (TourAircraft $a) => [
                    'fleetId' => $a->fleet_id,
                    'type' => $a->fleet->type,
                    'name' => $a->fleet->displayName(),
                ]),
            ],
            'fleet' => Fleet::query()->whereNotIn('id', $tour->aircraft->pluck('fleet_id'))
                ->orderBy('manufacturer')->orderBy('name')->get()
                ->map(fn (Fleet $f) => ['id' => $f->id, 'type' => $f->type, 'name' => $f->displayName()]),
            'difficulties' => array_map(fn (TourDifficulty $d) => $d->value, TourDifficulty::cases()),
        ]);
    }
}
