<?php

namespace App\Services\Aircraft;

use App\Models\AccountLedger;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\User;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Buys an aircraft and pays for it in one database transaction, so the
 * buyer never gets the aircraft without paying (or pays without getting
 * it). A null buyer buys for the Bush Divers fleet with the airline's
 * balance. Throws PurchaseRefused when the purchase can't go ahead.
 */
class PurchaseAircraft
{
    public function __construct(
        protected CalcAircraftPurchase $calcAircraftPurchase,
        protected CreateAircraft $createAircraft,
        protected AddUserTransaction $addUserTransaction,
        protected AddAirlineTransaction $addAirlineTransaction
    ) {
    }

    public function buyNew(Fleet $fleet, ?FleetVariant $variant, Airport $delivery, Airport $hub, string $registration, ?User $buyer): Aircraft
    {
        $invoice = $this->calcAircraftPurchase->forNew($fleet, $delivery, $variant);

        return DB::transaction(function () use ($fleet, $variant, $delivery, $hub, $registration, $buyer, $invoice) {
            $this->charge($buyer, $invoice['total']);

            $aircraft = $this->createAircraft->execute(
                ['id' => $fleet->id, 'reg' => $registration, 'hub' => $hub->identifier],
                $buyer,
                $delivery
            );
            if ($variant) {
                $aircraft->fleet_variant_id = $variant->id;
                $aircraft->save();
            }

            return $aircraft;
        });
    }

    public function buyUsed(Aircraft $aircraft, Airport $hub, string $registration, bool $inspection, ?User $buyer): Aircraft
    {
        return DB::transaction(function () use ($aircraft, $hub, $registration, $inspection, $buyer) {
            // Lock the listing so two buyers can't both have it.
            $aircraft = Aircraft::with('location')->lockForUpdate()->findOrFail($aircraft->id);
            if ($aircraft->owner_id !== null) {
                throw new PurchaseRefused('This aircraft is not for sale');
            }

            $invoice = $this->calcAircraftPurchase->forUsed($aircraft, $registration, $inspection);
            $this->charge($buyer, $invoice['total']);

            $aircraft->owner_id = $buyer->id ?? 0;
            $aircraft->hub_id = $hub->id;
            $aircraft->registration = Str::upper($registration);
            $aircraft->last_lat = $aircraft->location->lat;
            $aircraft->last_lon = $aircraft->location->lon;
            if ($inspection) {
                $aircraft->last_inspected_at = now();
            }
            $aircraft->save();

            return $aircraft;
        });
    }

    /**
     * Takes the money, checking the balance while holding a lock on the
     * buyer (or, for the fleet, on the airline's ledger) so two purchases
     * at once can't both spend it.
     */
    private function charge(?User $buyer, float $total): void
    {
        if ($buyer) {
            User::whereKey($buyer->id)->lockForUpdate()->first();
            if ($total > $buyer->balance) {
                throw new PurchaseRefused('Insufficient funds');
            }
            $this->addUserTransaction->execute($buyer->id, TransactionTypes::AircraftPurchase, -$total);

            return;
        }

        if ($total > (float) AccountLedger::query()->lockForUpdate()->sum('total')) {
            throw new PurchaseRefused('Insufficient funds');
        }
        $this->addAirlineTransaction->execute(AirlineTransactionTypes::GeneralExpenditure, $total, 'Purchase of aircraft');
    }
}
