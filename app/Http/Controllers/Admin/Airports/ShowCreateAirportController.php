<?php

namespace App\Http\Controllers\Admin\Airports;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShowCreateAirportController extends Controller
{
    /** A blank third-party airport, with the countries airports already use. */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/AirportEdit', [
            'airport' => null,
            'countries' => DB::table('airports')
                ->select('country as name', 'country_code as code')
                ->distinct()
                ->whereNotNull('country')
                ->whereNotNull('country_code')
                ->orderBy('country')
                ->get(),
        ]);
    }
}
