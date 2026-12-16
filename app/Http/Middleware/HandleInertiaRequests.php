<?php

namespace App\Http\Middleware;

use App\Models\Enums\PirepState;
use App\Models\Enums\TripStatus;
use App\Models\Pirep;
use App\Models\Trip;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    public function version(Request $request)
    {
        return parent::version($request);
    }

    /**
     * Defines the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'flash.success' => fn () => $request->session()->get('success'),
            'flash.error' => fn () => $request->session()->get('error'),
            'auth.user' => fn () => $request->user()
                ? $request->user()->only('id', 'name', 'email', 'private_name', 'pilot_id', 'current_airport_id', 'points', 'is_admin', 'user_roles', 'rank', 'balance', 'location')
                : null,
            // The sidebar's Plan a trip badge: trips being flown (one at most).
            'activeTrips' => fn () => $request->user()
                ? Trip::where('user_id', $request->user()->id)->where('status', TripStatus::ACTIVE)->count()
                : 0,
            // Admin pages only: the PIREPs badge in the admin sub-nav.
            'admin' => fn () => $request->is('admin/*') && $request->user()?->is_admin
                ? ['pirepsToReview' => Pirep::query()->where('state', PirepState::REVIEW)->count()]
                : null,
        ]);
    }
}
