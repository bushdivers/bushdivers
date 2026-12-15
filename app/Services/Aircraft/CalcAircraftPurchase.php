<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Services\Airports\CalcCostOfJumpseat;

class CalcAircraftPurchase
{
    public function __construct(protected CalcCostOfJumpseat $calcCostOfJumpseat)
    {
    }

    /**
     * The invoice for buying a new aircraft of a type, delivered from the
     * type's HQ to the given airport (ten times the jumpseat fare when they differ),
     * built as the given variant (its extra price on top).
     *
     * @return array{lines: list<array{key: string, label: string, amount: float}>, total: float}
     */
    public function forNew(Fleet $fleet, Airport $delivery, ?FleetVariant $variant = null): array
    {
        $fleet->loadMissing('hq');
        $lines = [['key' => 'aircraft', 'label' => 'Aircraft', 'amount' => (float) $fleet->new_price]];

        if ($variant && $variant->extra_price) {
            $lines[] = ['key' => 'variant', 'label' => $variant->name, 'amount' => (float) $variant->extra_price];
        }

        if ($fleet->hq && $fleet->hq->id !== $delivery->id) {
            $fare = $this->calcCostOfJumpseat->execute($fleet->hq->identifier, $delivery->identifier)['cost'];
            $lines[] = ['key' => 'delivery', 'label' => 'Delivery', 'amount' => round($fare * 10, 2)];
        }

        return $this->invoice($lines);
    }

    /**
     * The invoice for buying a used aircraft at its asking price.
     *
     * @return array{lines: list<array{key: string, label: string, amount: float}>, total: float}
     */
    public function forUsed(Aircraft $aircraft): array
    {
        return $this->invoice([
            ['key' => 'aircraft', 'label' => 'Aircraft', 'amount' => (float) $aircraft->sale_price],
        ]);
    }

    /**
     * @param  list<array{key: string, label: string, amount: float}>  $lines
     * @return array{lines: list<array{key: string, label: string, amount: float}>, total: float}
     */
    private function invoice(array $lines): array
    {
        return ['lines' => $lines, 'total' => round(array_sum(array_column($lines, 'amount')), 2)];
    }
}
