<?php

namespace App\Http\Controllers\Tours;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Services\Tours\DescribeTour;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowTourController extends Controller
{
    public function __construct(protected DescribeTour $describeTour)
    {
    }

    /**
     * One published tour: its route, figures, eligible aircraft, the ranked
     * pilots and the pilot's own progress. Read-only, so safe to prefetch.
     */
    public function __invoke(Request $request): Response
    {
        $tour = Tour::where('is_published', true)->withTourData()
            ->findOrFail($request->id);

        return Inertia::render('Tours/TourDetails', $this->describeTour->details($tour, $request->user()->id));
    }
}
