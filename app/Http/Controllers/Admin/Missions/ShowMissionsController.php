<?php

namespace App\Http\Controllers\Admin\Missions;

use App\Http\Controllers\Controller;
use App\Models\CommunityJob;
use Inertia\Inertia;
use Inertia\Response;

class ShowMissionsController extends Controller
{
    /** Missions: the live one first, then drafts, then completed, newest first. */
    public function __invoke(): Response
    {
        $missions = CommunityJob::query()
            ->with('hubAirport:id,identifier')
            ->withCount('jobs')
            ->latest('id')
            ->get()
            ->map(fn (CommunityJob $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'hub' => $m->hubAirport?->identifier,
                'jobs' => (int) $m->jobs_count,
                'status' => $m->is_completed ? 'completed' : ($m->is_published ? 'live' : 'draft'),
                'createdAt' => $m->created_at?->toIso8601String(),
                'completedAt' => $m->completed_at ? \Illuminate\Support\Carbon::parse($m->completed_at)->toIso8601String() : null,
            ])
            ->sortBy(fn ($m) => ['live' => 0, 'draft' => 1, 'completed' => 2][$m['status']])
            ->values();

        return Inertia::render('Admin/Missions', ['missions' => $missions]);
    }
}
