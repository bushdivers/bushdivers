<?php

namespace App\Http\Controllers\Admin\Tours;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Enums\TourDifficulty;
use App\Models\Tour;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EditTourController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $request->validate([
            'description' => 'required|string|max:5000',
            'region' => 'nullable|string|max:60',
            'difficulty' => ['nullable', Rule::enum(TourDifficulty::class)],
            'tags' => 'nullable|string|max:255',
        ]);

        $startAirport = Airport::where('identifier', $request->start)->first();
        if (!$startAirport) {
            return redirect()->back()->with(['error' => 'Invalid starting airport identifier']);
        }

        $tour = Tour::find($request->id);
        $tour->title = $request->title;
        $tour->description = $request->description;
        $tour->region = $request->region ?: null;
        $tour->difficulty = $request->difficulty ?: null;
        // Tags arrive comma separated: "STOL strips, Floats OK".
        $tags = array_values(array_filter(array_map('trim', explode(',', (string) $request->tags))));
        $tour->tags = $tags ?: null;
        if (!$tour->is_published) {
            $tour->start_airport_id = $startAirport->id;
        }
        $tour->save();
        return redirect()->back()->with(['success' => 'Tour updated.']);
    }
}
