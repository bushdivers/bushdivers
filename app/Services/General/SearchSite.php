<?php

namespace App\Services\General;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\User;

/**
 * The top bar's search: airports, aircraft and pilots matching what the
 * pilot typed, a few of each.
 */
class SearchSite
{
    public const LIMIT = 5;

    /**
     * @return array{airports: array<int, array<string, mixed>>, aircraft: array<int, array<string, mixed>>, pilots: array<int, array<string, mixed>>}
     */
    public function execute(string $query, User $user): array
    {
        $term = trim($query);

        return [
            'airports' => $this->airports($term, $user),
            'aircraft' => $this->aircraft($term, $user),
            'pilots' => $this->pilots($term),
        ];
    }

    /**
     * Open airports the pilot can fly to whose ICAO starts with, or whose
     * name contains, the search: ICAO matches first, then nearest.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function airports(string $term, User $user): array
    {
        $like = $this->escape(strtoupper($term));
        $from = $user->location;

        return Airport::whereClosed(false)
            ->forUser($user)
            ->where(fn ($q) => $q
                ->where('identifier', 'like', $like.'%')
                ->orWhere('name', 'like', '%'.$like.'%'))
            ->withRangeTo($from)
            ->orderByRaw('identifier like ? desc', [$like.'%'])
            ->when($from, fn ($q) => $q->orderBy('distance'), fn ($q) => $q->orderBy('identifier'))
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Airport $a) => [
                'identifier' => $a->identifier,
                'name' => $a->name,
                'country' => $a->country,
                'isHub' => (bool) $a->is_hub,
            ])
            ->all();
    }

    /**
     * The company fleet and the pilot's own aircraft, by registration.
     * Other pilots' aircraft and marketplace listings are left out.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function aircraft(string $term, User $user): array
    {
        return Aircraft::with('fleet', 'location')
            ->whereIn('owner_id', [Aircraft::FLEET_OWNER, $user->id])
            ->where('registration', 'like', $this->escape($term).'%')
            ->orderBy('registration')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Aircraft $a) => [
                'id' => $a->id,
                'registration' => $a->registration,
                'type' => $a->fleet?->displayName(),
                'location' => $a->location?->identifier,
                'isMine' => (int) $a->owner_id === $user->id,
            ])
            ->all();
    }

    /**
     * Active pilots, matched only on what their profile shows anyway: the
     * pilot ID (BDV0012, or 12) or the start of the first name, with at
     * most the surname's initial ("Russ W"). Never the full surname or email.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function pilots(string $term): array
    {
        $id = preg_match('/^(?:BDV)?0*(\d+)$/i', $term, $m) ? (int) $m[1] : null;
        $parts = preg_split('/\s+/', $term) ?: [];
        // A second word may only be the surname's initial.
        $name = count($parts) === 1 || (count($parts) === 2 && mb_strlen($parts[1]) === 1)
            ? $this->escape(implode(' ', $parts))
            : null;

        if ($id === null && $name === null) {
            return [];
        }

        return User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->when($id !== null, fn ($q) => $q->orWhere('id', $id))
                ->when($name !== null, fn ($q) => $q->orWhere('name', 'like', $name.'%')))
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'pilotId' => $u->pilot_id,
                'name' => $u->private_name,
            ])
            ->all();
    }

    protected function escape(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
