<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Services\Finance\Loans\CalcCreditLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShowUserFinancesController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, CalcCreditLimit $calcCreditLimit): Response
    {
        $accounts = DB::table('user_accounts')->where('user_id', Auth::user()->id)->orderBy('created_at', 'desc')->paginate(15);
        $balance = Auth::user()->balance;
        $loanAvailable = $calcCreditLimit->available($request->user());
        return Inertia::render('Crew/MyFinances', ['accounts' => $accounts, 'balance' => $balance, 'loanAvailable' => $loanAvailable]);
    }
}
