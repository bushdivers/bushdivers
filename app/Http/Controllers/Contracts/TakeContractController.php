<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Services\Contracts\TakeContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class TakeContractController extends Controller
{
    public function __invoke(Contract $contract, TakeContract $takeContract): RedirectResponse
    {
        if (!$takeContract->execute($contract, Auth::user())) {
            return redirect()->back()->with(['error' => 'Another pilot has just taken this contract']);
        }

        return redirect()->back()->with(['success' => 'Contract added to My contracts']);
    }
}
