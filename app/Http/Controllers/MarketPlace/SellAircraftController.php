<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\TransactionTypes;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SellAircraftController extends Controller
{
    protected AddUserTransaction $addUserTransaction;
    protected AddAirlineTransaction $addAirlineTransaction;

    public function __construct(
        AddUserTransaction $addUserTransaction,
        AddAirlineTransaction $addAirlineTransaction,
        protected CalcAircraftSalePrice $calcAircraftSalePrice
    ) {
        $this->addUserTransaction = $addUserTransaction;
        $this->addAirlineTransaction = $addAirlineTransaction;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke($id, $seller): RedirectResponse
    {
        $ac = Aircraft::with('fleet')->findOrFail($id);
        $user = Auth::user();

        $canSell = $seller === 'admin'
            ? $ac->owner_id === 0 && $user->hasRole('fleet_admin')
            : $ac->owner_id === $user->id;

        if (!$canSell) {
            return redirect()->back()->with(['error' => 'You do not own this aircraft']);
        }

        $price = $this->calcAircraftSalePrice->execute($ac);
        $ac->sale_price = $price;
        $ac->previous_owner_id = $ac->owner_id;
        $ac->owner_id = null;
        $ac->save();

        if ($seller == 'admin') {
            $this->addAirlineTransaction->execute(AirlineTransactionTypes::GeneralIncome, $price, 'Sale of aircraft', null, 'credit');
        } else {
            $this->addUserTransaction->execute(Auth::user()->id, TransactionTypes::AircraftSale, $price);
        }

        return redirect()->back()->with(['success' => 'Aircraft sold']);
    }
}
