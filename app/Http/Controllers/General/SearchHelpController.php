<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Services\General\HelpLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchHelpController extends Controller
{
    public function __construct(protected HelpLibrary $help)
    {
    }

    /** The help panel's search: topics whose title or text match. */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => 'required|string|max:80']);

        return response()->json(['topics' => $this->help->search($validated['q'])]);
    }
}
