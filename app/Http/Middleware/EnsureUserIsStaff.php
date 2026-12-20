<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Lets in admins and anyone with a role that has an admin page. */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isStaff()) {
            return redirect()->back()->with(['error' => 'You are not authorised']);
        }

        return $next($request);
    }
}
