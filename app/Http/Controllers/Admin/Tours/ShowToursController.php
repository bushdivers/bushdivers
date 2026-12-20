<?php

namespace App\Http\Controllers\Admin\Tours;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use Inertia\Inertia;
use Inertia\Response;

class ShowToursController extends Controller
{
    /** Every tour, drafts first, with how far along pilots are. */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/TourList', [
            'tours' => Tour::query()
                ->with('startingAirport:id,identifier')
                ->withCount([
                    'checkpoints',
                    'aircraft',
                    'participants',
                    'participants as completed_count' => fn ($q) => $q->where('is_completed', true),
                ])
                ->orderBy('is_published')
                ->orderBy('title')
                ->get()
                ->map(fn (Tour $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'start' => $t->startingAirport?->identifier,
                    'region' => $t->region,
                    'difficulty' => $t->difficulty?->value,
                    'legs' => (int) $t->checkpoints_count,
                    'aircraftTypes' => (int) $t->aircraft_count,
                    'pilots' => (int) $t->participants_count,
                    'completed' => (int) $t->completed_count,
                    'published' => (bool) $t->is_published,
                ]),
        ]);
    }
}
