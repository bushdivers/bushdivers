<?php

namespace App\Http\Controllers\Admin\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\Manufacturer;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Hq\ListCompanyFleet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowFleetListController extends Controller
{
    public const TABS = ['fleet', 'types', 'manufacturers'];

    public function __construct(
        protected ListCompanyFleet $listCompanyFleet,
        protected CalcAircraftSalePrice $calcAircraftSalePrice,
    ) {
    }

    /**
     * The company fleet, the aircraft types pilots can fly, and who makes
     * them, as three tabs of one page.
     */
    public function __invoke(Request $request): Response
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'fleet';
        $fleet = collect($this->listCompanyFleet->execute());
        $salePrices = Aircraft::with('fleet')->whereIn('id', $fleet->pluck('id'))->get()
            ->mapWithKeys(fn (Aircraft $ac) => [$ac->id => $this->calcAircraftSalePrice->execute($ac)]);

        return Inertia::render('Admin/FleetList', [
            'tab' => $tab,
            'aircraft' => $fleet->map(fn (array $ac) => [
                ...collect($ac)->only(['id', 'registration', 'name', 'hub', 'location', 'status', 'maintenanceReason', 'flight', 'airframeMins', 'condition'])->all(),
                'salePrice' => (float) ($salePrices[$ac['id']] ?? 0),
            ])->values(),
            'types' => Fleet::query()
                ->with('defaultVariant')
                ->withCount(['aircraft as company_aircraft_count' => fn ($q) => $q->where('owner_id', 0)])
                ->withCount('variants')
                ->orderBy('manufacturer')
                ->orderBy('name')
                ->get()
                ->map(fn (Fleet $f) => [
                    'id' => $f->id,
                    'type' => $f->type,
                    'name' => $f->name,
                    'manufacturer' => $f->getAttribute('manufacturer'),
                    'category' => $f->aircraft_type?->label() ?? 'Other',
                    'seats' => $f->defaultVariant ? (int) $f->defaultVariant->pax_capacity : null,
                    'payload' => $f->defaultVariant ? (int) $f->defaultVariant->cargo_capacity : null,
                    'newPrice' => $f->new_price === null ? null : (float) $f->new_price,
                    'companyFleet' => (bool) $f->company_fleet,
                    'rental' => (bool) $f->is_rental,
                    'soldNew' => (bool) $f->can_purchase_new,
                    'companyAircraft' => (int) $f->company_aircraft_count,
                    'variants' => (int) $f->variants_count,
                ]),
            'manufacturers' => Manufacturer::query()->withCount('fleet')->orderBy('name')->get()
                ->map(fn (Manufacturer $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'logoUrl' => $m->logo_url ?: null,
                    'types' => (int) $m->fleet_count,
                ]),
            'hubs' => Airport::query()->where('is_hub', true)->orderBy('identifier')->pluck('identifier'),
        ]);
    }
}
