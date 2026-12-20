<?php

namespace App\Http\Controllers\Rentals;

use App\Http\Controllers\Controller;
use App\Models\Rental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ExtendRentalController extends Controller
{
    /**
     * Move one of the pilot's rentals' return date back a day (free).
     */
    public function __invoke(Rental $rental): RedirectResponse
    {
        if ($rental->user_id !== Auth::id() || !$rental->is_active) {
            abort(404);
        }

        $rental->return_by = ($rental->return_by ?? now())->copy()->addDay();
        $rental->save();

        return redirect()->back()->with(['success' => 'Rental extended by a day']);
    }
}
