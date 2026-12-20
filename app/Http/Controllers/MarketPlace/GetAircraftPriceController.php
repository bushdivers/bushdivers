<?php

namespace App\Http\Controllers\MarketPlace;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Services\Aircraft\CalcAircraftSalePrice;
use Illuminate\Http\JsonResponse;

class GetAircraftPriceController extends Controller
{
    public function __construct(protected CalcAircraftSalePrice $calcAircraftSalePrice)
    {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke($id): JsonResponse
    {
        $aircraft = Aircraft::with('fleet')->findOrFail($id);

        return response()->json(['price' => $this->calcAircraftSalePrice->execute($aircraft)]);
    }
}
