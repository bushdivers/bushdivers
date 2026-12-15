<?php

namespace App\Http\Controllers\Admin\Dispatch;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminAddDispatch;
use App\Models\Airport;
use App\Models\CargoType;
use App\Services\Contracts\GenerateContractDetails;
use App\Services\Contracts\StoreContracts;
use Illuminate\Http\RedirectResponse;

class CreateDispatchController extends Controller
{
    public function __construct(protected GenerateContractDetails $generateContractDetails, protected StoreContracts $storeContracts)
    {
    }


    /**
     * Creates `copies` identical contracts between two airports. Pay and
     * expiry are generated as for any contract (each copy its own expiry).
     */
    public function __invoke(AdminAddDispatch $request): RedirectResponse
    {
        $origin = Airport::where('identifier', $request->source_airport_id)->firstOrFail();
        $destination = Airport::where('identifier', $request->destination_airport_id)->firstOrFail();
        /** @var CargoType $cargo */
        $cargo = CargoType::findOrFail($request->integer('cargo_type_id'));
        $copies = $request->integer('copies');

        $contracts = [];
        for ($i = 0; $i < $copies; $i++) {
            $contracts[] = $this->generateContractDetails->execute($origin, $destination, [
                'name' => $cargo->text,
                'type' => $cargo->type,
                'qty' => $request->integer('cargo_qty'),
                'min_cargo_split' => $cargo->min_cargo_split,
            ]);
        }
        if (in_array(null, $contracts, true)) {
            return redirect()->back()->with(['error' => 'Failed to generate contract details']);
        }

        $this->storeContracts->execute($contracts);

        return redirect()->back()->with([
            'success' => "Created {$copies} ".($copies === 1 ? 'contract' : 'contracts')." {$origin->identifier} → {$destination->identifier}",
        ]);
    }
}
