<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\TransactionTypes;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Aircraft\SaleBlocker;
use App\Services\Finance\AddUserTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SellAircraftController extends Controller
{
    protected AddUserTransaction $addUserTransaction;
    protected AddAirlineTransaction $addAirlineTransaction;

    public function __construct(
        AddUserTransaction $addUserTransaction,
        AddAirlineTransaction $addAirlineTransaction,
        protected CalcAircraftSalePrice $calcAircraftSalePrice,
        protected SaleBlocker $saleBlocker
    ) {
        $this->addUserTransaction = $addUserTransaction;
        $this->addAirlineTransaction = $addAirlineTransaction;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke($id, $seller): RedirectResponse
    {
        $user = Auth::user();

        // Locked so a double click can't sell (and pay for) the aircraft twice.
        $error = DB::transaction(function () use ($id, $seller, $user) {
            $ac = Aircraft::with('fleet')->lockForUpdate()->findOrFail($id);

            $canSell = $seller === 'admin'
                ? $ac->owner_id === 0 && $user->hasRole('fleet_admin')
                : $ac->owner_id === $user->id;

            if (!$canSell) {
                return 'You do not own this aircraft';
            }

            if ($reason = $this->saleBlocker->reason($ac)) {
                return $reason;
            }

            $price = $this->calcAircraftSalePrice->execute($ac);
            $ac->sale_price = $price;
            $ac->previous_owner_id = $ac->owner_id;
            $ac->owner_id = null;
            $ac->save();

            if ($seller == 'admin') {
                $this->addAirlineTransaction->execute(AirlineTransactionTypes::GeneralIncome, $price, 'Sale of aircraft', null, 'credit');
            } else {
                $this->addUserTransaction->execute($user->id, TransactionTypes::AircraftSale, $price);
            }

            return null;
        });

        if ($error) {
            return redirect()->back()->with(['error' => $error]);
        }

        return redirect()->back()->with(['success' => 'Aircraft sold']);
    }
}
