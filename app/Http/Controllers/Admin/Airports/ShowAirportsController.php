<?php

namespace App\Http\Controllers\Admin\Airports;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowAirportsController extends Controller
{
    public const PER_PAGE = 30;

    /** Third-party airports, searchable, plus the last bulk upload's results. */
    public function __invoke(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('Admin/Airports', [
            'filters' => ['search' => $search],
            'total' => Airport::thirdParty()->count(),
            'airports' => Inertia::scroll(fn () => Airport::thirdParty()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('identifier', 'like', $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('location', 'like', '%' . $search . '%')
                    ->orWhere('country', 'like', '%' . $search . '%')))
                ->orderBy('identifier')
                ->paginate(self::PER_PAGE)
                ->through(fn (Airport $a) => [
                    'id' => $a->id,
                    'identifier' => $a->identifier,
                    'name' => $a->name,
                    'location' => $a->location,
                    'country' => $a->country,
                    'size' => $a->size === null ? null : (int) $a->size,
                    'runwayLength' => $a->longest_runway_length === null ? null : (int) $a->longest_runway_length,
                    'surface' => $a->longest_runway_surface,
                    'avgas' => (bool) $a->has_avgas,
                    'jet' => (bool) $a->has_jetfuel,
                ])),
            'bulkUploadResults' => session('bulkUploadResults'),
        ]);
    }
}
