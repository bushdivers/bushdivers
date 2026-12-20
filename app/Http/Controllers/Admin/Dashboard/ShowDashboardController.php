<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowDashboardController extends Controller
{
    /** The periods to pick from: a week, a month and three months. */
    public const PERIODS = [7, 30, 90];
    public const DEFAULT_DAYS = 30;

    /**
     * How the community is flying: headline figures now, the breakdowns
     * deferred so the page renders first.
     */
    public function __invoke(Request $request): Response
    {
        $days = $request->integer('days', self::DEFAULT_DAYS);
        if (! in_array($days, self::PERIODS, true)) {
            $days = self::DEFAULT_DAYS;
        }
        $dashboard = new AdminDashboard($days);

        return Inertia::render('Admin/Dashboard', [
            'days' => $days,
            'summary' => $dashboard->summary(),
            'perDay' => Inertia::defer(fn () => $dashboard->perDay()),
            'topPilots' => Inertia::defer(fn () => $dashboard->topPilots()),
            'countries' => Inertia::defer(fn () => $dashboard->topCountries(), 'breakdowns'),
            'simulators' => Inertia::defer(fn () => $dashboard->simulators(), 'breakdowns'),
            'tracker' => Inertia::defer(fn () => $dashboard->trackerVersions(), 'breakdowns'),
        ]);
    }
}
