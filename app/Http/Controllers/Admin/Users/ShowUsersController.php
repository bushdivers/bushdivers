<?php

namespace App\Http\Controllers\Admin\Users;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ShowUsersController extends Controller
{
    public const PER_PAGE = 30;

    /**
     * Every member, or just staff or inactive members, searchable by pilot
     * ID, name or email. Roles and active status are changed from the list.
     * Inactive members are left off the roster and member counts.
     */
    public function __invoke(Request $request): Response
    {
        $view = in_array($request->query('view'), ['staff', 'inactive'], true) ? $request->query('view') : 'all';
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('Admin/Users', [
            'filters' => ['view' => $view, 'search' => $search],
            'counts' => [
                'all' => User::query()->count(),
                'staff' => $this->staff(User::query())->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
            ],
            'roles' => Role::query()->orderBy('role')->get(['id', 'role']),
            'users' => Inertia::scroll(fn () => $this->users($view, $search)
                ->paginate(self::PER_PAGE)
                ->through(fn (User $u) => $this->row($u))),
        ]);
    }

    /** @return Builder<User> */
    protected function users(string $view, string $search): Builder
    {
        return User::query()
            ->with('roles', 'rank:id,name')
            ->addSelect(['last_flight_at' => Pirep::query()
                ->selectRaw('max(submitted_at)')
                ->whereColumn('pireps.user_id', 'users.id')
                ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW]),
            ])
            ->when($view === 'staff', fn ($q) => $this->staff($q))
            ->when($view === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search) {
                $number = preg_match('/^BDV0*(\d+)$/i', $search, $m) ? (int) $m[1] : null;
                $q->where(fn ($q) => $q
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->when($number, fn ($q) => $q->orWhere('id', $number)));
            })
            ->orderByDesc('is_admin')
            ->orderBy('id');
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    protected function staff(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('is_admin', true)->orWhereHas('roles'));
    }

    protected function row(User $u): array
    {
        return [
            'id' => $u->id,
            'pilotId' => $u->pilot_id,
            'name' => $u->name,
            'email' => $u->email,
            'rank' => $u->rank?->name,
            'joinedAt' => $u->created_at?->toIso8601String(),
            'lastFlightAt' => $u->last_flight_at ? Carbon::parse($u->last_flight_at)->toIso8601String() : null,
            'flights' => (int) $u->flights,
            'isAdmin' => (bool) $u->is_admin,
            'roleIds' => $u->roles->pluck('id')->all(),
            'isActive' => (bool) $u->is_active,
        ];
    }
}
