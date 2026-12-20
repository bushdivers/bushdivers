<?php

namespace App\Http\Controllers\Admin\Users;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SetStatusController extends Controller
{
    /**
     * Mark a member active or inactive. Says which, so a double click can't undo it.
     */
    public function __invoke(Request $request, int $userId): RedirectResponse
    {
        $validated = $request->validate(['active' => 'required|boolean']);
        $user = User::findOrFail($userId);

        if ($user->id === $request->user()->id) {
            return redirect()->back()->with(['error' => 'You cannot change your own status']);
        }

        $user->is_active = (bool) $validated['active'];
        $user->save();

        return redirect()->back()->with(['success' => 'User has been updated']);
    }
}
