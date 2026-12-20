<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Hq\CountCompanyAssets;
use App\Services\Hq\ListCompanyFleet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowHqFleetController extends Controller
{
    public function __construct(
        protected CountCompanyAssets $countCompanyAssets,
        protected ListCompanyFleet $listCompanyFleet
    ) {
    }

    /** Every company aircraft: where it is, what it's doing and its upkeep. */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Hq/Fleet', [
            'counts' => $this->countCompanyAssets->execute(),
            'aircraft' => $this->listCompanyFleet->execute((int) $user->current_airport_id),
        ]);
    }
}
