<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Hq\CountCompanyAssets;
use App\Services\Hq\ListCompanyFleet;
use App\Services\Hq\ListCompanyHubs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowHqHubsController extends Controller
{
    public function __construct(
        protected CountCompanyAssets $countCompanyAssets,
        protected ListCompanyFleet $listCompanyFleet,
        protected ListCompanyHubs $listCompanyHubs
    ) {
    }

    /** Each hub: runway, fuel, the fleet based there and open contracts, with the weather deferred. */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $fleet = $this->listCompanyFleet->execute((int) $user->current_airport_id);

        return Inertia::render('Hq/Hubs', [
            'counts' => $this->countCompanyAssets->execute(),
            'hubs' => $this->listCompanyHubs->execute($fleet, $user),
            'weather' => Inertia::defer(fn () => $this->listCompanyHubs->weather()),
        ]);
    }
}
