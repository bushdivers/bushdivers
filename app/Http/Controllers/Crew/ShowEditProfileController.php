<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Enums\SimType;
use App\Models\User;
use App\Services\User\CreateApiToken;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowEditProfileController extends Controller
{
    public function __construct(protected CreateApiToken $createApiToken)
    {
    }

    /**
     * The pilot's profile and settings to edit, with their Bush Tracker key
     * (made the first time it's needed).
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->api_token === null) {
            $this->createApiToken->execute($user);
        }

        return Inertia::render('Crew/ProfileEdit', [
            'profile' => [
                'id' => $user->id,
                'pilotId' => $user->pilot_id,
                'name' => $user->name,
                'email' => $user->email,
                'bio' => $user->bio ?? '',
                'country' => $user->country ?? '',
                'simulator' => $user->simulator?->value ?? '',
                'discord_username' => $user->discord_username ?? '',
                'msfs_username' => $user->msfs_username ?? '',
                'volanta_username' => $user->volanta_username ?? '',
                'profile_public' => (bool) $user->profile_public,
                'allow_thirdparty_airport' => (bool) $user->allow_thirdparty_airport,
                'allow_thirdparty_hub' => (bool) $user->allow_thirdparty_hub,
            ],
            // For the preview above the form.
            'rank' => $user->rank?->name,
            'location' => $user->location?->identifier,
            'memberSince' => $user->created_at?->toIso8601String(),
            'apiToken' => $user->api_token,
            'simulators' => collect(SimType::cases())
                ->map(fn (SimType $s) => ['value' => $s->value, 'label' => $s->label()])
                ->all(),
        ]);
    }
}
