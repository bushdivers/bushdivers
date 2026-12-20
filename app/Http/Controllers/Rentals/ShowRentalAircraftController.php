<?php

namespace App\Http\Controllers\Rentals;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Enums\AircraftType;
use App\Models\Enums\FuelType;
use App\Models\Enums\RentalTerms;
use App\Models\Fleet;
use App\Services\Contracts\CountContractsThatFit;
use App\Services\Contracts\GetAvailableContracts;
use App\Services\Rentals\CanRentAt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowRentalAircraftController extends Controller
{
    public function __construct(
        protected CanRentAt $canRentAt,
        protected GetAvailableContracts $getAvailableContracts,
        protected CountContractsThatFit $countContractsThatFit
    ) {
    }

    /**
     * The aircraft types the pilot can rent at their airport, with the
     * terms, and how many of the contracts waiting here each could carry.
     */
    public function __invoke(Request $request): Response
    {
        $here = Airport::findOrFail(Auth::user()->current_airport_id);
        $contracts = $this->getAvailableContracts->execute($here, Auth::user());

        $fleet = Fleet::with(['defaultVariant'])
            ->whereHas('variants')
            ->where('is_rental', true)
            ->when($here->has_avgas && !$here->has_jetfuel, fn ($q) => $q->where('fuel_type', FuelType::AVGAS))
            ->when($here->has_jetfuel && !$here->has_avgas, fn ($q) => $q->where('fuel_type', FuelType::JET))
            ->orderBy('rental_cost')
            ->get();

        return Inertia::render('Rentals/RentalList', [
            'airport' => [
                'icao' => $here->identifier,
                'name' => $here->name,
            ],
            'contractsHere' => $contracts->count(),
            'aircraft' => $fleet->map(fn (Fleet $f) => [
                'id' => $f->id,
                'name' => $f->displayName(),
                'type' => $f->type,
                'aircraftType' => $f->aircraft_type?->value,
                'hasFloats' => (bool) $f->has_floats,
                'fuelType' => (int) $f->fuel_type,
                'imageUrl' => $f->rental_image ?: ($f->image_url ?: null),
                'rate' => (float) $f->rental_cost,
                'payload' => (int) $f->defaultVariant?->cargo_capacity,
                'seats' => (int) $f->defaultVariant?->pax_capacity,
                'range' => (int) $f->defaultVariant?->range,
                'cruise' => (int) $f->cruise_speed,
                'canRent' => $this->canRentAt->execute($f, $here),
                'fits' => $f->defaultVariant ? $this->countContractsThatFit->execute($contracts, $f->defaultVariant) : 0,
            ])->values(),
            'aircraftTypes' => collect(AircraftType::cases())
                ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                ->values()
                ->all(),
            'terms' => [
                'periodDays' => RentalTerms::PERIOD_DAYS,
                'minimumHours' => RentalTerms::MINIMUM_HOURS,
                'lateFeePerDay' => RentalTerms::LATE_FEE_PER_DAY,
                'dropOffHours' => RentalTerms::DROP_OFF_HOURS,
            ],
        ]);
    }
}
