<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseAircraftRequest;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Services\Aircraft\PurchaseAircraft;
use App\Services\Aircraft\PurchaseRefused;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    public function __construct(protected PurchaseAircraft $purchaseAircraft)
    {
    }

    /**
     * Buy a new or used aircraft, for the pilot or (admin) for the fleet.
     * The server prices it; nothing the browser sends about money is used.
     */
    public function __invoke(PurchaseAircraftRequest $request, $buyer): RedirectResponse
    {
        if ($buyer === 'admin' && !Auth::user()->hasRole('fleet_admin')) {
            return redirect()->back()->with(['error' => 'You do not have permission to access this area']);
        }

        $owner = $buyer === 'admin' ? null : Auth::user();
        $hub = Airport::where('identifier', $request->hub)->firstOrFail();

        try {
            $aircraft = $request->purchaseType === 'new'
                ? $this->buyNew($request, $hub, $owner)
                : $this->purchaseAircraft->buyUsed(
                    Aircraft::findOrFail($request->id),
                    $hub,
                    $request->reg,
                    $request->boolean('inspection'),
                    $owner
                );
        } catch (PurchaseRefused $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }

        return redirect()->route('aircraft', $aircraft->id)->with(['success' => 'Aircraft purchased']);
    }

    private function buyNew(PurchaseAircraftRequest $request, Airport $hub, $owner): Aircraft
    {
        $fleet = Fleet::with('hq')->findOrFail($request->id);
        if (!$fleet->can_purchase_new) {
            throw new PurchaseRefused('This aircraft cannot be bought new');
        }

        // Collected at the maker's HQ, or delivered to where the buyer is.
        $delivery = Airport::where('identifier', $request->deliveryIcao)->first();
        if (!$delivery || !in_array($delivery->id, [$fleet->hq_airport_id, Auth::user()->current_airport_id])) {
            throw new PurchaseRefused('It can be collected at the factory or delivered to your airport');
        }

        $variant = null;
        if ($request->variant) {
            $variant = FleetVariant::where('fleet_id', $fleet->id)->find($request->variant);
            if (!$variant || (!$variant->is_default && $variant->extra_price === null)) {
                throw new PurchaseRefused('This version cannot be bought new');
            }
        }

        return $this->purchaseAircraft->buyNew($fleet, $variant, $delivery, $hub, $request->reg, $owner);
    }
}
