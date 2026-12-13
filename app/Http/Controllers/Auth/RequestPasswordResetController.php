<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class RequestPasswordResetController extends Controller
{
    public function __construct()
    {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(PasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        // Give the same answer whether or not the email has an account (and
        // when throttled, which only happens for real accounts), so the form
        // can't be used to find out who is registered.
        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return redirect()->route('login.index')->with([
                'success' => 'If that email has an account, we\'ve sent a link to reset your password.',
            ]);
        }

        return redirect()->back()->with(['error' => 'Error sending password reset.']);
    }
}
