<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Services\General\HelpLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowHelpController extends Controller
{
    public function __construct(protected HelpLibrary $help)
    {
    }

    /** The help panel: a topic by slug, or the topic for the page the pilot is on. */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => 'required_without:page|nullable|string|max:80',
            'page' => 'required_without:topic|nullable|string|max:120',
        ]);

        $topic = isset($validated['topic'])
            ? $this->help->present($validated['topic'])
            : $this->help->forPage($validated['page']);

        abort_if($topic === null, 404);

        return response()->json($topic);
    }
}
