<?php

namespace App\Http\Controllers\MarketPlace;

use App\Models\AccountLedger;
use App\Models\Airport;
use Illuminate\Support\Facades\Auth;

/**
 * Props both invoice pages (new and used) share.
 */
class PurchasePageProps
{
    /**
     * @return array<string, mixed>
     */
    public static function shared(string $buyer, Airport $here): array
    {
        return [
            'buyer' => $buyer,
            'balance' => $buyer === 'admin' ? (float) AccountLedger::getBalance() : (float) Auth::user()->balance,
            'here' => ['icao' => $here->identifier, 'name' => $here->name],
            // The fleet's aircraft are based at hubs; a pilot's can be based anywhere.
            'hubs' => $buyer === 'admin'
                ? Airport::where('is_hub', true)->orderBy('identifier')->get()
                    ->map(fn (Airport $a) => ['icao' => $a->identifier, 'name' => $a->name])
                    ->values()
                : null,
        ];
    }
}
