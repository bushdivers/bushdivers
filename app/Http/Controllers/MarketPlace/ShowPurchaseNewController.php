<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Fleet;
use App\Services\Aircraft\CalcAircraftPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowPurchaseNewController extends Controller
{
    public function __construct(protected CalcAircraftPurchase $calcAircraftPurchase)
    {
    }

    /**
     * The invoice for a new aircraft of a type, as the chosen variant:
     * collected at the maker's HQ or delivered to the pilot's airport.
     */
    public function __invoke(Request $request, $fleetId, $buyer): Response
    {
        $fleet = Fleet::with(['hq', 'variants'])->findOrFail($fleetId);
        abort_unless($fleet->can_purchase_new && $fleet->new_price > 0, 404);

        $variant = $fleet->variants->firstWhere('id', (int) $request->query('variant'))
            ?? $fleet->variants->firstWhere('is_default', true);
        if ($variant && !$variant->is_default && $variant->extra_price === null) {
            $variant = $fleet->variants->firstWhere('is_default', true);
        }

        $here = Airport::findOrFail(Auth::user()->current_airport_id);
        $options = collect([$here, $fleet->hq])
            ->filter()
            ->unique('id')
            ->map(fn (Airport $a) => [
                'icao' => $a->identifier,
                'name' => $a->name,
                'isHq' => $a->id === $fleet->hq?->id,
                'invoice' => $this->calcAircraftPurchase->forNew($fleet, $a, $variant),
            ])
            ->values();

        return Inertia::render('Marketplace/Purchase', [
            ...PurchasePageProps::shared($buyer, $here),
            'purchaseType' => 'new',
            'fleet' => [
                'id' => $fleet->id,
                'name' => $fleet->displayName(),
                'type' => $fleet->type,
                'imageUrl' => $fleet->rental_image ?: ($fleet->image_url ?: null),
            ],
            'variant' => $variant ? ['id' => $variant->id, 'name' => $variant->name, 'isDefault' => $variant->is_default] : null,
            'delivery' => $options,
        ]);
    }
}
