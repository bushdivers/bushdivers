<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboard;
use Inertia\Inertia;
use Inertia\Response;

class ShowDashboardController extends Controller
{
    public const DAYS = 30;

    /**
     * How the community is flying: headline figures now, the breakdowns
     * deferred so the page renders first.
     */
    public function __invoke(): Response
    {
        $dashboard = new AdminDashboard(self::DAYS);

        return Inertia::render('Admin/Dashboard', [
            'days' => self::DAYS,
            'summary' => $dashboard->summary(),
            'perDay' => Inertia::defer(fn () => $dashboard->perDay()),
            'topPilots' => Inertia::defer(fn () => $dashboard->topPilots()),
            'countries' => Inertia::defer(fn () => $dashboard->topCountries(), 'breakdowns'),
            'simulators' => Inertia::defer(fn () => $dashboard->simulators(), 'breakdowns'),
            'tracker' => Inertia::defer(fn () => $dashboard->trackerVersions(), 'breakdowns'),
        ]);
    }
}
