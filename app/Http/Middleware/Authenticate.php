<?php

namespace App\Http\Middleware;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            return route('login');
        }
        return null;
    }

    /**
     * A deactivated member is turned away everywhere, on the site and from
     * the tracker, and signed out of any session they still have.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array<int, string>  $guards
     */
    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, $guards);

        $user = $request->user();
        if (! $user || $user->is_active) {
            return;
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('error', trans('auth.deactivated'));
        }

        throw new AuthenticationException(trans('auth.deactivated'), $guards, $this->redirectTo($request));
    }
}
