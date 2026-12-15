<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\AccountLedger;
use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\MaintenanceTypes;
use App\Models\Enums\TransactionTypes;
use App\Services\Aircraft\AddMaintenanceLog;
use App\Services\Aircraft\CalcMaintenanceQuote;
use App\Services\Aircraft\ResetAircraftMaintenanceTimes;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerformMaintenanceController extends Controller
{
    protected ResetAircraftMaintenanceTimes $resetAircraftMaintenanceTimes;
    protected AddMaintenanceLog $addMaintenanceLog;
    protected AddAirlineTransaction $addAirlineTransaction;
    protected AddUserTransaction $addUserTransaction;

    public function __construct(
        ResetAircraftMaintenanceTimes $resetAircraftMaintenanceTimes,
        AddMaintenanceLog $addMaintenanceLog,
        AddAirlineTransaction $addAirlineTransaction,
        AddUserTransaction $addUserTransaction,
        protected CalcMaintenanceQuote $calcMaintenanceQuote
    ) {
        $this->resetAircraftMaintenanceTimes = $resetAircraftMaintenanceTimes;
        $this->addMaintenanceLog = $addMaintenanceLog;
        $this->addAirlineTransaction = $addAirlineTransaction;
        $this->addUserTransaction = $addUserTransaction;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $engine = null;
        $aircraft = Aircraft::with('location', 'fleet')->findOrFail($request->aircraft);
        $user = Auth::user();

        $canMaintain = $aircraft->owner_id === 0
            ? $user->hasRole('fleet_manager')
            : $aircraft->owner_id === $user->id;
        if (!$canMaintain) {
            return redirect()->back()->with(['error' => 'You do not own this aircraft']);
        }

        if (!$this->calcMaintenanceQuote->availableAt($aircraft)) {
            return redirect()->back()->with(['error' => 'You cannot perform maintenance at this location']);
        }

        if ($request->engine) {
            $engine = AircraftEngine::where('aircraft_id', $aircraft->id)->findOrFail($request->engine);
        }
        $cost = $this->calcMaintenanceQuote->execute($aircraft, (int) $request->type, $engine);

        if ($aircraft->owner_id > 0) {
            if ($cost > $user->balance) {
                return redirect()->back()->with(['error' => 'Insufficient funds to perform maintenance']);
            }
        } elseif ($cost > AccountLedger::getBalance()) {
            return redirect()->back()->with(['error' => 'Insufficient funds to perform maintenance']);
        }

        if ($request->type == MaintenanceTypes::GeneralMaintenance) {
            $aircraft->update(['wear' => 100]);
        } elseif ($request->type == MaintenanceTypes::EngineMaintenance) {
            $aircraft->engines()->update(['wear' => 100]);
        } else {
            $this->resetAircraftMaintenanceTimes->execute($aircraft->id, $request->type, $request->engine);
        }

        $this->addMaintenanceLog->execute($aircraft->id, $request->type, $user->id, $cost, $request->engine);
        if ($aircraft->owner_id > 0) {
            $this->addUserTransaction->execute($aircraft->owner_id, TransactionTypes::AircraftMaintenanceFee, -$cost);
        } else {
            $this->addAirlineTransaction->execute(AirlineTransactionTypes::AircraftMaintenanceFee, $cost, 'Maintenance: '.$aircraft->registration);
        }

        return redirect()->back()->with(['success' => 'Maintenance performed successfully']);
    }
}
