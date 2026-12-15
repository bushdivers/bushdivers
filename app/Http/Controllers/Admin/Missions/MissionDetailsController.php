<?php

namespace App\Http\Controllers\Admin\Missions;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\CommunityJob;
use App\Models\CommunityJobContract;
use App\Models\Enums\CargoType;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class MissionDetailsController extends Controller
{
    /** A mission: its details, its jobs and, for a hub mission, the hub's ferry flights. */
    public function __invoke(Request $request, CommunityJob $communityJob): Response
    {
        $communityJob->load('hubAirport');
        $jobs = CommunityJobContract::with(['departureAirport:id,identifier', 'arrivalAirport:id,identifier'])
            ->where('community_job_id', $communityJob->id)
            ->orderBy('id')
            ->get();

        $hubAircraft = $communityJob->hub_airport_id
            ? Aircraft::with(['fleet', 'location'])
                ->isFleet()
                ->where('hub_id', $communityJob->hub_airport_id)
                ->orderBy('registration')
                ->get()
                ->map(fn (Aircraft $a) => [
                    'id' => $a->id,
                    'registration' => $a->registration,
                    'type' => $a->fleet?->type,
                    'location' => $a->location?->identifier,
                    'isFerry' => (bool) $a->is_ferry,
                    'ferryUserId' => $a->ferry_user_id === null ? null : (int) $a->ferry_user_id,
                ])
            : [];

        return Inertia::render('Admin/MissionDetails', [
            'mission' => [
                'id' => $communityJob->id,
                'name' => $communityJob->name,
                'description' => $communityJob->description,
                'allowPrivate' => (bool) $communityJob->allow_private,
                'published' => (bool) $communityJob->is_published,
                'completed' => (bool) $communityJob->is_completed,
                'completedAt' => $communityJob->completed_at ? Carbon::parse($communityJob->completed_at)->toIso8601String() : null,
                'hub' => $communityJob->hubAirport
                    ? ['identifier' => $communityJob->hubAirport->identifier, 'name' => $communityJob->hubAirport->name]
                    : null,
            ],
            'jobs' => $jobs->map(fn (CommunityJobContract $j) => [
                'id' => $j->id,
                'from' => $j->departureAirport?->identifier,
                'to' => $j->arrivalAirport?->identifier,
                'kind' => $j->cargo_type === CargoType::Passenger ? 'passenger' : 'cargo',
                'cargo' => $j->cargo,
                'qty' => (int) ($j->cargo_type === CargoType::Passenger ? $j->pax : $j->payload),
                'remaining' => (int) ($j->cargo_type === CargoType::Passenger ? $j->remaining_pax : $j->remaining_payload),
                'recurring' => (bool) $j->is_recurring,
                'completed' => (bool) $j->is_completed,
            ]),
            'hubAircraft' => $hubAircraft,
            'hubSuppliesCost' => PublishMissionController::HUB_SUPPLIES_COST,
            'otherMissionLive' => CommunityJob::query()->whereKeyNot($communityJob->id)
                ->where('is_published', true)->where('is_completed', false)->exists(),
            'bulkUploadResults' => $request->session()->pull('bulkUploadResults'),
        ]);
    }
}
