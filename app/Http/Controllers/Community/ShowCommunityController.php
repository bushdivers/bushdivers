<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\CommunityJob;
use App\Services\Community\DescribeMission;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowCommunityController extends Controller
{
    public function __construct(protected DescribeMission $describeMission)
    {
    }

    /**
     * The live community mission (regular or hub), or the last one completed
     * when none is running. Read-only, so safe to prefetch.
     */
    public function __invoke(Request $request): Response
    {
        $mission = CommunityJob::where('is_published', true)
            ->where('is_completed', false)
            ->first();

        if (!$mission) {
            return Inertia::render('Community/Jobs', [
                'mission' => null,
                'lastMission' => $this->describeMission->last(),
            ]);
        }

        return Inertia::render('Community/Jobs', [
            ...$this->describeMission->details($mission, $request->user()->id),
            'lastMission' => null,
        ]);
    }
}
