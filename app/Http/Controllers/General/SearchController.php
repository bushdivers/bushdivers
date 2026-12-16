<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Services\General\SearchSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(protected SearchSite $searchSite)
    {
    }

    /** The top bar's search: a few airports, aircraft and pilots. */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => 'required|string|min:2|max:40']);

        return response()->json($this->searchSite->execute($validated['q'], $request->user()));
    }
}
