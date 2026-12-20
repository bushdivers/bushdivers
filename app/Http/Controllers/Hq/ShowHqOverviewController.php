<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use App\Services\Finance\CompanyLedger;
use App\Services\Hq\CountCompanyAssets;
use App\Services\Hq\ListCompanyFleet;
use App\Services\Hq\ListCompanyHubs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowHqOverviewController extends Controller
{
    public const ACTIVE_DAYS = 30;
    public const HISTORY_MONTHS = 12;

    public function __construct(
        protected CompanyLedger $ledger,
        protected CountCompanyAssets $countCompanyAssets,
        protected ListCompanyFleet $listCompanyFleet,
        protected ListCompanyHubs $listCompanyHubs
    ) {
    }

    /**
     * The company at a glance: money, fleet, hubs and pilots, what's flying
     * now, and the balance over the last year (deferred).
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $fleet = $this->listCompanyFleet->execute((int) $user->current_airport_id);
        $hubs = $this->listCompanyHubs->execute($fleet, $user);
        $since = now()->subDays(self::ACTIVE_DAYS);
        $recent = Pirep::query()
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->where('submitted_at', '>=', $since);

        return Inertia::render('Hq/Overview', [
            'counts' => $this->countCompanyAssets->execute(),
            'summary' => [
                'balance' => $this->ledger->balance(),
                'changeThisMonth' => $this->ledger->changeThisMonth(),
                'available' => collect($fleet)->where('status', 'available')->count(),
                'countries' => collect($hubs)->pluck('country')->filter()->unique()->values()->all(),
                'activePilots' => (clone $recent)->distinct()->count('user_id'),
                'flights' => $recent->count(),
            ],
            'fleet' => collect($fleet)
                ->map(fn (array $ac) => collect($ac)->only(['id', 'registration', 'name', 'status', 'flight'])->all())
                ->values(),
            'hubs' => collect($hubs)
                ->map(fn (array $hub) => collect($hub)->only(['icao', 'name', 'location', 'country', 'aircraft', 'openContracts'])->all())
                ->values(),
            'months' => Inertia::defer(fn () => $this->ledger->months(self::HISTORY_MONTHS)),
        ]);
    }
}
