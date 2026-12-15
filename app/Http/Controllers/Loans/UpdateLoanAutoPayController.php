<?php

namespace App\Http\Controllers\Loans;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UpdateLoanAutoPayController extends Controller
{
    /**
     * Turn auto-pay on the pilot's loan on or off.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['autoPay' => ['required', 'boolean']]);

        $loan = $request->user()->activeLoan;
        abort_unless($loan, 404);

        $loan->auto_pay = $validated['autoPay'];
        $loan->save();

        return redirect()->back();
    }
}
