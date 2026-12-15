<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;

class UpdateProfileController extends Controller
{
    /**
     * Save the pilot's profile and settings, and the password when one is
     * given, then show them their profile.
     */
    public function __invoke(ProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->bio = $data['bio'] ?? null;
        $user->country = $data['country'] ?? null;
        $user->simulator = $data['simulator'] ?? null;
        $user->discord_username = $data['discord_username'] ?? null;
        $user->msfs_username = $data['msfs_username'] ?? null;
        $user->volanta_username = $data['volanta_username'] ?? null;
        $user->profile_public = $request->boolean('profile_public');
        $user->allow_thirdparty_airport = $request->boolean('allow_thirdparty_airport');
        $user->allow_thirdparty_hub = $request->boolean('allow_thirdparty_hub');
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return redirect()->route('pilots.show', $user)->with(['success' => 'Profile updated']);
    }
}
