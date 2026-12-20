<?php

namespace App\Http\Middleware;

use App\Models\Enums\PirepState;
use App\Models\Enums\TripStatus;
use App\Models\Pirep;
use App\Models\Trip;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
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
     * Controllers flash messages the Laravel way (`redirect()->with('success',
     * …)`). Pass them on as Inertia flash data: sent once with the next page
     * and never kept in its props, so partial and deferred reloads don't show
     * them again.
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->hasSession()) {
            $messages = array_filter([
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ]);
            if ($messages) {
                Inertia::flash($messages);
            }
        }

        return parent::handle($request, $next);
    }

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
            'auth.user' => fn () => $request->user()
                ? $request->user()->only('id', 'name', 'email', 'private_name', 'pilot_id', 'current_airport_id', 'points', 'is_admin', 'user_roles', 'rank', 'balance', 'location')
                : null,
            // The sidebar's Plan a trip badge: the trip planned or being flown (one at most).
            'activeTrips' => fn () => $request->user()
                ? Trip::where('user_id', $request->user()->id)->whereIn('status', TripStatus::current())->count()
                : 0,
            // The top bar's flight status chip: a flight filed or in the air, if any.
            'activeFlight' => fn () => $request->user() ? $this->activeFlight($request->user()) : null,
            // Admin pages only: the PIREPs badge in the admin sub-nav.
            'admin' => fn () => $request->is('admin/*') && $request->user()?->is_admin
                ? ['pirepsToReview' => Pirep::query()->where('state', PirepState::REVIEW)->count()]
                : null,
        ]);
    }

    /** @return array{state: 'filed'|'flying', from: string|null, to: string|null}|null */
    protected function activeFlight(User $user): ?array
    {
        $pirep = Pirep::with('depAirport:id,identifier', 'arrAirport:id,identifier')
            ->where('user_id', $user->id)
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->first();

        return $pirep ? [
            'state' => (int) $pirep->state === PirepState::IN_PROGRESS ? 'flying' : 'filed',
            'from' => $pirep->depAirport?->identifier,
            'to' => $pirep->arrAirport?->identifier,
        ] : null;
    }
}
