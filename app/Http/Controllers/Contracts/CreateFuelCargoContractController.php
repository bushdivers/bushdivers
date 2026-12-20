<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Http\Requests\FuelCargoRequest;
use App\Models\Airport;
use App\Models\Enums\FuelType;
use App\Services\Contracts\CreateFuelContract;
use App\Services\Dispatch\CalcFuelWeight;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CreateFuelCargoContractController extends Controller
{
    protected CreateFuelContract $createFuelContract;
    public function __construct(CreateFuelContract $createCustomRoute, protected CalcFuelWeight $calcFuelWeight)
    {
        $this->createFuelContract = $createCustomRoute;
    }

    public function __invoke(FuelCargoRequest $request): RedirectResponse
    {
        try {
            $airport = Airport::where('identifier', $request->destination)->firstOrFail();
            if ($airport->is_hub) {
                return redirect()->back()->with(['error' => 'Cannot create fuel cargo contract for a hub']);
            }
            $departure = Auth::user()->location;
            $fuelType = (int) $request->fuel_type;
            $qty = (int) $request->qty;

            // Hubs, and airports that don't track stock (null), have no limit.
            $stock = $fuelType == FuelType::AVGAS ? $departure->avgas_qty : $departure->jetfuel_qty;
            if (!$departure->is_hub && $stock !== null && $qty > $stock) {
                return redirect()->back()->with(['error' => 'Not enough fuel for sale here']);
            }

            $weight = (int) round($this->calcFuelWeight->execute($fuelType, $qty));
            $this->createFuelContract->execute($departure, $airport, $qty, $fuelType, $weight, Auth::user());
            return redirect()->back()->with(['success' => 'Fuel cargo contract created']);
        } catch (ModelNotFoundException $exception) {
            return redirect()->back()->with(['error' => 'Airport not found']);
        }
    }
}
