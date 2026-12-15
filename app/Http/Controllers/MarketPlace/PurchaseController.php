<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\AccountLedger;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Services\Aircraft\CalcAircraftPurchase;
use App\Services\Aircraft\CreateAircraft;
use App\Services\Aircraft\GenerateAircraft;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    protected CreateAircraft $createAircraft;
    protected AddUserTransaction $addUserTransaction;
    protected AddAirlineTransaction $addAirlineTransaction;
    protected GenerateAircraft $generateAircraft;

    public function __construct(AddUserTransaction $addUserTransaction, CreateAircraft $createAircraft, GenerateAircraft $generateAircraft, AddAirlineTransaction $addAirlineTransaction, protected CalcAircraftPurchase $calcAircraftPurchase)
    {
        $this->addUserTransaction = $addUserTransaction;
        $this->createAircraft = $createAircraft;
        $this->generateAircraft = $generateAircraft;
        $this->addAirlineTransaction = $addAirlineTransaction;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, $buyer)
    {
        if ($buyer === 'admin' && !Auth::user()->hasRole('fleet_admin')) {
            return redirect()->back()->with(['error' => 'You do not have permission to access this area']);
        }

        if ($request->purchaseType == 'new') {
            $request->validate([
                'purchaseType' => 'required',
                'hub' => 'required',
                'reg' => 'required|min:2|max:8|unique:aircraft,registration',
                'deliveryIcao' => 'required',
            ]);
        } else {
            $request->validate([
                'purchaseType' => 'required',
                'hub' => 'required',
                'reg' => 'required|min:2|max:8',
                'id' => 'required|exists:aircraft,id',
            ]);
        }
        $hub = Airport::where('identifier', $request->hub)->first();
        if (!$hub) {
            return redirect()->back()->with(['error' => 'Airport specified as hub does not exist']);
        }

        if ($request->purchaseType == 'new') {
            $fleet = Fleet::with('hq')->findOrFail($request->id);
            if (!$fleet->can_purchase_new) {
                return redirect()->back()->with(['error' => 'This aircraft cannot be bought new']);
            }
            $currentAirport = Airport::where('identifier', $request->deliveryIcao)->first();
            if (!$currentAirport) {
                return redirect()->back()->with(['error' => 'Delivery airport does not exist']);
            }
            $variant = null;
            if ($request->variant) {
                $variant = FleetVariant::where('fleet_id', $fleet->id)->find($request->variant);
                if (!$variant || (!$variant->is_default && $variant->extra_price === null)) {
                    return redirect()->back()->with(['error' => 'This version cannot be bought new']);
                }
            }
            $invoice = $this->calcAircraftPurchase->forNew($fleet, $currentAirport, $variant);
        } else {
            $aircraft = Aircraft::with('location')->findOrFail($request->id);
            if ($aircraft->owner_id !== null) {
                return redirect()->back()->with(['error' => 'This aircraft is not for sale']);
            }
            if ($request->reg != $aircraft->registration) {
                $aircraftCount = Aircraft::where('registration', $request->reg)
                    ->count();
                if ($aircraftCount > 0) {
                    return redirect()->back()->with(['error' => 'Aircraft registration already exists']);
                }
            }
            $invoice = $this->calcAircraftPurchase->forUsed($aircraft, $request->reg, $request->boolean('inspection'));
        }

        // check balance & process funds
        $balance = $buyer === 'admin' ? AccountLedger::getBalance() : Auth::user()->balance;
        if ($invoice['total'] > $balance) {
            return redirect()->back()->with(['error' => 'Insufficient funds']);
        }

        if ($request->purchaseType == 'new') {
            $aircraft = $this->createAircraft->execute($request->all(), $buyer === 'admin' ? null : Auth::user(), $currentAirport);
            if ($variant) {
                $aircraft->fleet_variant_id = $variant->id;
                $aircraft->save();
            }
        } else {
            $aircraft->last_lat = $aircraft->location->lat;
            $aircraft->last_lon = $aircraft->location->lon;

            $aircraft->owner_id = $buyer === 'admin' ? 0 : Auth::user()->id;
            $aircraft->hub_id = $hub->id;
            $aircraft->registration = Str::upper($request->reg);
            if ($request->boolean('inspection')) {
                $aircraft->last_inspected_at = now();
            }
            $aircraft->save();
        }
        if ($buyer === 'admin') {
            $this->addAirlineTransaction->execute(AirlineTransactionTypes::GeneralExpenditure, $invoice['total'], 'Purchase of aircraft');
        } else {
            $this->addUserTransaction->execute(Auth::user()->id, TransactionTypes::AircraftPurchase, -$invoice['total']);
        }
        return redirect()->to('/aircraft/'.$aircraft->id)->with(['success' => 'Aircraft purchased']);
    }
}
