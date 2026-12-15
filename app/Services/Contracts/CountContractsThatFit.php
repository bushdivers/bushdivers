<?php

namespace App\Services\Contracts;

use App\Models\Enums\CargoType;
use App\Models\Contract;
use App\Models\Enums\WeightConsts;
use App\Models\FleetVariant;
use Illuminate\Support\Collection;

class CountContractsThatFit
{
    /**
     * How many of the contracts an aircraft could carry on their own:
     * passengers need a seat each (at the standard weight), cargo needs
     * the payload.
     *
     * @param  Collection<int, Contract>  $contracts
     */
    public function execute(Collection $contracts, FleetVariant $variant): int
    {
        return $contracts->filter(function (Contract $c) use ($variant) {
            if ($c->cargo_type === CargoType::Passenger) {
                return $c->cargo_qty <= $variant->pax_capacity
                    && $c->cargo_qty * WeightConsts::PERSON_WEIGHT <= $variant->cargo_capacity;
            }

            return ($c->payload ?? $c->cargo_qty) <= $variant->cargo_capacity;
        })->count();
    }
}
