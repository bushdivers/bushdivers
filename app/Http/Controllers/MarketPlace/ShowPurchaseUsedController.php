<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PurchaseFees;
use App\Services\Aircraft\CalcAircraftPurchase;
use App\Services\Aircraft\DescribeAircraftHealth;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowPurchaseUsedController extends Controller
{
    public function __construct(
        protected CalcAircraftPurchase $calcAircraftPurchase,
        protected DescribeAircraftHealth $describeAircraftHealth
    ) {
    }

    /**
     * The invoice for a used aircraft for sale, with the optional fees the
     * buyer can add (a new registration, a pre-purchase inspection).
     */
    public function __invoke($id, $buyer): Response
    {
        $aircraft = Aircraft::with(['fleet', 'location', 'engines', 'lastVariant'])->findOrFail($id);
        abort_unless($aircraft->owner_id === null, 404);

        $here = Airport::findOrFail(Auth::user()->current_airport_id);

        return Inertia::render('Marketplace/Purchase', [
            ...PurchasePageProps::shared($buyer, $here),
            'purchaseType' => 'used',
            'fleet' => [
                'id' => $aircraft->fleet->id,
                'name' => $aircraft->fleet->displayName(),
                'type' => $aircraft->fleet->type,
                'imageUrl' => $aircraft->fleet->rental_image ?: ($aircraft->fleet->image_url ?: null),
            ],
            'aircraft' => [
                'id' => $aircraft->id,
                'registration' => $aircraft->registration,
                'location' => ['icao' => $aircraft->location->identifier, 'name' => $aircraft->location->name],
                'airframeMins' => (int) $aircraft->flight_time_mins,
                'health' => $this->describeAircraftHealth->execute($aircraft),
                'variant' => $aircraft->lastVariant && !$aircraft->lastVariant->is_default ? $aircraft->lastVariant->name : null,
            ],
            'invoice' => $this->calcAircraftPurchase->forUsed($aircraft),
            'fees' => [
                'reRegistration' => PurchaseFees::RE_REGISTRATION,
                'inspection' => PurchaseFees::INSPECTION,
            ],
        ]);
    }
}
