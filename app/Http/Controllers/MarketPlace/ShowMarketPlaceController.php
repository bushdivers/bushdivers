<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\AccountLedger;
use App\Models\Enums\AircraftType;
use App\Models\Fleet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowMarketPlaceController extends Controller
{
    /**
     * The aircraft types for sale, new and used. The admin buyer sees the
     * company fleet types and buys with the airline's balance.
     */
    public function __invoke(Request $request, $buyer): Response
    {
        $query = Fleet::with(['manufacturer', 'defaultVariant'])
            ->whereHas('variants');

        if ($buyer === 'admin') {
            $query->where('company_fleet', true);
        } else {
            $query->where(
                fn ($q) => $q->where('used_low_price', '>', 0)
                    ->orWhere('new_price', '>', 0)
            );
        }

        $fleet = $query->orderBy('name')->get();

        return Inertia::render('Marketplace/Index', [
            'fleet' => $fleet->map(fn (Fleet $f) => [
                'id' => $f->id,
                'name' => $f->displayName(),
                'manufacturer' => $f->getRelation('manufacturer')?->name ?? $f->getAttribute('manufacturer'),
                'type' => $f->type,
                'aircraftType' => $f->aircraft_type?->value,
                'imageUrl' => $f->rental_image ?: ($f->image_url ?: null),
                'newPrice' => $f->can_purchase_new && $f->new_price > 0 ? (float) $f->new_price : null,
                'usedFrom' => $f->used_low_price > 0 ? (float) $f->used_low_price : null,
                'payload' => (int) $f->defaultVariant?->cargo_capacity,
                'seats' => (int) $f->defaultVariant?->pax_capacity,
                'cruise' => (int) $f->cruise_speed,
                'hasFloats' => (bool) $f->has_floats,
            ])->values(),
            'buyer' => $buyer,
            'balance' => $buyer === 'admin' ? (float) AccountLedger::getBalance() : (float) Auth::user()->balance,
            'aircraftTypes' => collect(AircraftType::cases())
                ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                ->values()
                ->all(),
        ]);
    }
}
