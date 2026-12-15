<?php

namespace App\Http\Controllers\Tours;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Models\TourCheckpointUser;
use App\Services\Tours\DescribeTour;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowToursController extends Controller
{
    public function __construct(protected DescribeTour $describeTour)
    {
    }

    /**
     * Published tours, each with its legs, distance, pilot count and the
     * pilot's own progress. Filtering happens on the page: the list is short.
     */
    public function __invoke(Request $request): Response
    {
        $mine = TourCheckpointUser::where('user_id', $request->user()->id)->get()->groupBy('tour_id');

        $tours = Tour::where('is_published', true)->withTourData()
            ->orderBy('title')
            ->get()
            ->map(fn (Tour $tour) => $this->describeTour->summary($tour, $mine->get($tour->id, collect())));

        return Inertia::render('Tours/Tours', ['tours' => $tours]);
    }
}
