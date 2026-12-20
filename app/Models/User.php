<?php

namespace App\Models;

use App\Models\Enums\SimType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /**
     * @use HasFactory<\Database\Factories\UserFactory>
     */
    use HasFactory;
    use HasApiTokens;
    use Notifiable;

    /** Matches the column default, so a user made in memory has it too. */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',

        'current_airport_id',

        'allow_thirdparty_airport',
        'allow_thirdparty_hub',
        'allow_campsite_airport',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'reset_token',
        'api_token',
        'email',
        'name',
        'user_roles',
        'roles',
        'balance',
        'loan',
        'opt_in',
        'is_admin',

    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'simulator' => SimType::class,
        'profile_public' => 'boolean',
    ];

    protected $appends = [
        'private_name',
        'pilot_id',
        'user_roles',
        'balance'
    ];

    /**
     * @return Attribute<string, never>
     */
    protected function privateName(): Attribute
    {
        return Attribute::make(
            get: function () {
                $split = explode(' ', $this->name);

                if (count($split) >= 2) {
                    return $split[0] . ' ' . mb_substr($split[1], 0, 1);
                } else {
                    return $this->name;
                }
            }
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function pilotId(): Attribute
    {
        return Attribute::make(
            get: function () {
                $number = \sprintf('BDV%04d', $this->id);
                return $number;
            }
        );
    }

    public function getRank(): ?Rank
    {
        return Rank::find($this->rank_id);

    }

    /**
     * @return Attribute<array<int, string>, never>
     */
    protected function userRoles(): Attribute
    {
        return Attribute::make(
            get: function () {
                $r = [];
                foreach ($this->roles as $role) {
                    $r[] = $role->role;
                }

                return $r;
            }
        );
    }

    public function hasRole(string $role): bool
    {
        return $this->is_admin || in_array($role, $this->user_roles);
    }

    /** Roles that open a section of Admin (see the routes for which). */
    public const STAFF_ROLES = ['dispatcher', 'tour_admin', 'fleet_admin', 'airport_manager'];

    /** Admins, and anyone with a role that has an Admin page. */
    public function isStaff(): bool
    {
        return $this->is_admin || array_intersect(self::STAFF_ROLES, $this->user_roles) !== [];
    }

    /**
     * @return Attribute<float, never>
     */
    protected function balance(): Attribute
    {
        return Attribute::make(
            get: fn () => DB::table('user_accounts')
                ->where('user_id', $this->id)
                ->sum('total'),
        );
    }

    /**
     * @return BelongsTo<Rank, $this>
     */
    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    /**
     * @return BelongsToMany<Award, $this>
     */
    public function awards(): BelongsToMany
    {
        return $this->belongsToMany(Award::class, 'award_user')->orderBy('awards.type')->orderBy('awards.value');
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'current_airport_id');
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * @return HasOne<Pirep, $this>
     */
    public function latestPirep(): HasOne
    {
        return $this->hasOne(Pirep::class)->latestOfMany('submitted_at');
    }

    /**
     * @return HasMany<Pirep, $this>
     */
    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class)->orderBy('submitted_at', 'desc');
    }

    /**
     * The pilot's loan that isn't paid off yet, if any.
     *
     * @return HasOne<Loan, $this>
     */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->where('is_paid', false);
    }
}
