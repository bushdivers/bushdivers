<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\User;
use App\Services\Contracts\TakeContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BidForContractController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, TakeContract $takeContract): JsonResponse
    {
        $contract = Contract::with(['depAirport'])->findOrFail($request->id);
        if ($request->action == 'remove') {
            if ($contract->user_id > 0 && $contract->user_id != $request->userId) {
                return \response()->json(['message' => 'You do not own this contract'], 403);
            }

            if ($contract->is_fuel) {
                $contract->depAirport->adjustFuel($contract->fuel_type, $contract->fuel_qty);
                $contract->delete();
                return \response()->json(['message' => 'Contract updated']);
            }

            $contract->is_available = true;
            $contract->user_id = null;
            $contract->save();
            Cache::forget($contract->depAirport->id.'-contracts');
        } else {
            $user = User::findOrFail($request->userId);
            if (!$takeContract->execute($contract, $user)) {
                return \response()->json(['message' => 'This contract has been taken by another pilot'], 403);
            }
        }


        return \response()->json(['message' => 'Contract updated']);
    }
}
