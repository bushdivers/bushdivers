<?php

namespace App\Services\Admin;

use App\Models\Enums\AircraftType;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\Manufacturer;
use App\Models\Upload;

/**
 * Props for the admin aircraft type pages: the type's fields as the form
 * edits them, its variants and liveries, and the choices the form offers.
 */
class DescribeFleetForEdit
{
    /** The form's choices, for both adding and editing a type. */
    public function options(): array
    {
        return [
            'manufacturers' => Manufacturer::query()->orderBy('name')->get(['id', 'name']),
            'categories' => collect(AircraftType::cases())
                ->map(fn (AircraftType $t) => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
        ];
    }

    public function fleet(Fleet $f): array
    {
        $f->loadMissing('hq', 'variants', 'uploads');

        return [
            'id' => $f->id,
            'type' => $f->type,
            'name' => $f->name,
            'manufacturer' => $f->getAttribute('manufacturer'),
            'manufacturerId' => $f->manufacturer_id,
            'aircraftType' => $f->aircraft_type?->value ?? AircraftType::OTHER->value,
            'hasFloats' => (bool) $f->has_floats,
            'powerplants' => $f->powerplants,
            'engines' => (int) $f->number_of_engines,
            'fuelType' => (int) $f->fuel_type,
            'tboHours' => (int) round($f->tbo_mins / 60),
            'ceiling' => (int) $f->service_ceiling,
            'cruise' => (int) $f->cruise_speed,
            'size' => $f->size,
            'companyFleet' => (bool) $f->company_fleet,
            'isRental' => (bool) $f->is_rental,
            'rentalCost' => (float) $f->rental_cost,
            'rentalNeedsLargeAirport' => $f->rental_size > 0,
            'hq' => $f->hq?->identifier,
            'canPurchaseNew' => (bool) $f->can_purchase_new,
            'newPrice' => $f->new_price === null ? null : (float) $f->new_price,
            'usedLowPrice' => $f->used_low_price === null ? null : (float) $f->used_low_price,
            'usedHighPrice' => $f->used_high_price === null ? null : (float) $f->used_high_price,
            'image' => ['url' => $f->image_url ?: null, 'credit' => $f->fleet_image_credit],
            'showroomImage' => ['url' => $f->rental_image ?: null, 'credit' => $f->rental_image_credit],
            'variants' => $f->variants->sortByDesc('is_default')->values()->map(fn (FleetVariant $v) => $this->variant($v)),
            'liveries' => $f->uploads->where('upload_type', 'livery')->values()->map(fn (Upload $u) => [
                'id' => $u->id,
                'name' => $u->display_name,
                'author' => $u->author,
                'url' => $u->url,
                'size' => $u->size === null ? null : (int) $u->size,
                'sims' => $this->sims($u->sim_type),
            ]),
        ];
    }

    public function variant(FleetVariant $v): array
    {
        return [
            'id' => $v->id,
            'name' => $v->name,
            'isDefault' => (bool) $v->is_default,
            'pax' => (int) $v->pax_capacity,
            'cargo' => (int) $v->cargo_capacity,
            'fuel' => (int) $v->fuel_capacity,
            'range' => (int) $v->range,
            'mtow' => (int) $v->mtow,
            'zfw' => (int) $v->zfw,
            'extraPrice' => (float) $v->extra_price,
            'sims' => $this->sims($v->sim_type),
        ];
    }

    /** @return array<int, string> */
    protected function sims(mixed $simTypes): array
    {
        return collect($simTypes ?? [])->map(fn ($s) => $s->value)->values()->all();
    }
}
