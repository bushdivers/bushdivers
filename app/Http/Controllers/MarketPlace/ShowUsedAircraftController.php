<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\AccountLedger;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Services\Aircraft\CalcAircraftPurchase;
use App\Services\Aircraft\DescribeAircraftHealth;
use App\Services\Aircraft\GenerateAircraft;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowUsedAircraftController extends Controller
{
    public function __construct(
        protected GenerateAircraft $generateAircraft,
        protected CalcAircraftPurchase $calcAircraftPurchase,
        protected DescribeAircraftHealth $describeAircraftHealth
    ) {
    }

    /**
     * A type for sale: buying it new (with its variants) and the used ones
     * within 300 nm. Opening the page tops up the used listings, so don't
     * prefetch it.
     */
    public function __invoke($fleet, $buyer): Response
    {
        $here = Airport::findOrFail(Auth::user()->current_airport_id);
        $type = Fleet::with(['hq', 'variants', 'manufacturer'])->findOrFail($fleet);

        $this->generateAircraft->execute($type->id, $here);

        $nearby = Airport::inRangeOf($here, 0, 300)->pluck('id');
        $used = Aircraft::with('location', 'engines', 'previousOwner', 'lastVariant')
            ->whereNull('owner_id')
            ->where('fleet_id', $type->id)
            ->whereIn('current_airport_id', $nearby)
            ->get()
            ->map(fn (Aircraft $ac) => [
                'id' => $ac->id,
                'registration' => $ac->registration,
                'location' => [
                    'icao' => $ac->location->identifier,
                    'name' => $ac->location->name,
                    'distance' => (int) round($here->distanceTo($ac->location)),
                ],
                'airframeMins' => (int) $ac->flight_time_mins,
                'health' => $this->describeAircraftHealth->execute($ac),
                'variant' => $ac->lastVariant && !$ac->lastVariant->is_default ? $ac->lastVariant->name : null,
                'previousOwner' => match (true) {
                    $ac->previous_owner_id !== null && (int) $ac->previous_owner_id === 0 => 'Bush Divers fleet',
                    $ac->previousOwner !== null => $ac->previousOwner->private_name,
                    default => null,
                },
                'price' => (float) $ac->sale_price,
            ])
            ->sortBy([['location.distance', 'asc'], ['price', 'asc']])
            ->values();

        $canBuyNew = $type->can_purchase_new && $type->new_price > 0;
        $delivery = $canBuyNew
            ? collect($this->calcAircraftPurchase->forNew($type, $here)['lines'])->firstWhere('key', 'delivery')
            : null;

        return Inertia::render('Marketplace/UsedAircraft', [
            'buyer' => $buyer,
            'balance' => $buyer === 'admin' ? (float) AccountLedger::getBalance() : (float) Auth::user()->balance,
            'airport' => ['icao' => $here->identifier, 'name' => $here->name],
            'type' => [
                'id' => $type->id,
                'name' => $type->displayName(),
                'manufacturer' => $type->getRelation('manufacturer')?->name ?? $type->getAttribute('manufacturer'),
                'type' => $type->type,
                'imageUrl' => $type->rental_image ?: ($type->image_url ?: null),
                'cruise' => (int) $type->cruise_speed,
                'fuelType' => (int) $type->fuel_type,
                'tboMins' => (int) $type->tbo_mins,
                'usedLow' => $type->used_low_price > 0 ? (float) $type->used_low_price : null,
                'usedHigh' => $type->used_high_price > 0 ? (float) $type->used_high_price : null,
            ],
            'buyNew' => $canBuyNew ? [
                'price' => (float) $type->new_price,
                'hq' => $type->hq?->identifier,
                'delivery' => $delivery ? (float) $delivery['amount'] : 0.0,
                'variants' => $type->variants
                    ->filter(fn (FleetVariant $v) => $v->is_default || $v->extra_price !== null)
                    ->sortByDesc('is_default')
                    ->map(fn (FleetVariant $v) => [
                        'id' => $v->id,
                        'name' => $v->name,
                        'isDefault' => $v->is_default,
                        'extraPrice' => (float) ($v->extra_price ?? 0),
                        'payload' => (int) $v->cargo_capacity,
                        'seats' => (int) $v->pax_capacity,
                        'range' => (int) $v->range,
                    ])
                    ->values(),
            ] : null,
            'used' => $used,
        ]);
    }
}
