<?php

namespace App\Http\Controllers\Admin\Pireps;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Services\Admin\ListPirepsForReview;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowPirepsListController extends Controller
{
    public const PER_PAGE = 25;

    public function __construct(protected ListPirepsForReview $listPireps)
    {
    }

    /**
     * PIREPs waiting for a person to check (manual PIREPs), or all filed
     * PIREPs, searchable by pilot, airport or PIREP number.
     */
    public function __invoke(Request $request): Response
    {
        $view = $request->query('view') === 'all' ? 'all' : 'review';
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('Admin/Pireps', [
            'filters' => ['view' => $view, 'search' => $search],
            'toReview' => Pirep::query()->where('state', PirepState::REVIEW)->count(),
            'approveOlderThan' => ApproveOlderPirepsController::DAYS,
            'pireps' => Inertia::scroll(fn () => $this->listPireps->execute($view, $search, self::PER_PAGE)),
        ]);
    }
}
