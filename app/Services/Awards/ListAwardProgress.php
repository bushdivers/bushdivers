<?php

namespace App\Services\Awards;

use App\Models\Award;
use App\Models\Enums\AwardType;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Every award with whether the pilot has earned it (and when, if recorded)
 * and, for awards counted from their career, how far along they are.
 * Measured the same way as CheckAwardStatus.
 */
class ListAwardProgress
{
    /**
     * @return array<int, array{id: int, name: string, image: string, description: ?string, earned: bool, earnedAt: ?string, progress: ?array{current: int, target: int}}>
     */
    public function execute(User $user): array
    {
        $earned = DB::table('award_user')
            ->where('user_id', $user->id)
            ->get(['award_id', 'created_at'])
            ->keyBy('award_id');
        $measures = $this->measures($user);

        return Award::orderBy('type')->orderBy('value')->get()
            ->map(function (Award $award) use ($earned, $measures) {
                $isEarned = $earned->has($award->id);
                $current = $measures[$award->type] ?? null;

                return [
                    'id' => $award->id,
                    'name' => $award->name,
                    'image' => $award->image,
                    'description' => $this->describe($award),
                    'earned' => $isEarned,
                    'earnedAt' => $isEarned && $earned[$award->id]->created_at
                        ? Carbon::parse($earned[$award->id]->created_at)->toIso8601String()
                        : null,
                    'progress' => $current === null ? null : [
                        'current' => min($current, (int) $award->value),
                        'target' => (int) $award->value,
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Where the pilot is on each award type that is counted from their
     * career. Hub, tour and one-off awards have no measure.
     *
     * @return array<int, int>
     */
    protected function measures(User $user): array
    {
        $accepted = Pirep::where('user_id', $user->id)->where('state', PirepState::ACCEPTED);

        return [
            AwardType::HOURS => intdiv((int) $user->flights_time, 60),
            AwardType::FLIGHTS => (int) $user->flights,
            AwardType::MONTHS => (int) $user->created_at->diffInMonths(Carbon::now()),
            AwardType::DISTANCE => (int) (clone $accepted)->sum('distance'),
            AwardType::AIRPORTS => (int) (clone $accepted)->distinct()->count('arrival_airport_id'),
        ];
    }

    protected function describe(Award $award): ?string
    {
        $value = number_format((int) $award->value);

        return match ((int) $award->type) {
            AwardType::HOURS => "Fly {$value} hours",
            AwardType::FLIGHTS => "Fly {$value} flights",
            AwardType::MONTHS => "Be a member for {$value} months",
            AwardType::DISTANCE => "Fly {$value} nm",
            AwardType::AIRPORTS => "Land at {$value} airports",
            default => null,
        };
    }
}
