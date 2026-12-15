<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShowProfileController extends Controller
{
    /**
     * The pilot's own profile is their page under /pilots.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route('pilots.show', $request->user());
    }
}
