<?php

namespace App\Http\Controllers\Aircraft;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\RentalTerms;
use App\Models\Pirep;
use App\Models\Rental;
use App\Services\Aircraft\CalcAircraftEarnings;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Aircraft\DescribeAircraftHealth;
use App\Services\Rentals\CalcRentalReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowMyAircraftController extends Controller
{
    public function __construct(
        protected DescribeAircraftHealth $describeAircraftHealth,
        protected CalcAircraftSalePrice $calcAircraftSalePrice,
        protected CalcAircraftEarnings $calcAircraftEarnings,
        protected CalcRentalReturn $calcRentalReturn
    ) {
    }

    /**
     * The aircraft the pilot owns and rents, with what each needs next.
     */
    public function __invoke(Request $request): Response
    {
        $userId = Auth::id();

        $aircraft = Aircraft::with(['fleet', 'engines', 'location', 'hub'])
            ->where('owner_id', $userId)
            ->orderBy('registration')
            ->get();
        $rentals = Rental::with(['fleet', 'location', 'hub'])
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->orderBy('registration')
            ->get();

        $ownedFlights = $this->activeFlights($aircraft->pluck('id')->all(), false);
        $rentalFlights = $this->activeFlights($rentals->pluck('id')->all(), true);

        return Inertia::render('Fleet/MyAircraft', [
            'owned' => $aircraft->map(fn (Aircraft $ac) => [
                ...$this->common($ac),
                'hub' => $this->airport($ac->hub),
                'airframeMins' => (int) $ac->flight_time_mins,
                'health' => $this->describeAircraftHealth->execute($ac),
                'flight' => $ownedFlights[$ac->id] ?? null,
            ])->values(),
            'rentals' => $rentals->map(fn (Rental $rental) => [
                ...$this->common($rental),
                'returnTo' => $this->airport($rental->hub),
                'rate' => (float) $rental->fleet->rental_cost,
                'flight' => $rentalFlights[$rental->id] ?? null,
                'startedAt' => $rental->started_at?->toIso8601String(),
                'returnBy' => $rental->return_by?->toIso8601String(),
                'returnCharges' => $this->calcRentalReturn->execute($rental),
                'dropOffFee' => round(RentalTerms::DROP_OFF_HOURS * (float) $rental->fleet->rental_cost, 2),
            ])->values(),
            'fleetValue' => round($aircraft->sum(fn (Aircraft $ac) => $this->calcAircraftSalePrice->execute($ac)), 2),
            'earnedThisMonth' => Inertia::defer(
                fn () => $this->calcAircraftEarnings->forPilot($userId, now()->startOfMonth())
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function common(Aircraft|Rental $ac): array
    {
        return [
            'id' => $ac->id,
            'registration' => $ac->registration,
            'type' => $ac->fleet->type,
            'name' => trim($ac->fleet->manufacturer.' '.$ac->fleet->name),
            'imageUrl' => $ac->fleet->image_url ?: null,
            'location' => $this->airport($ac->location),
            'fuelOnboard' => (float) $ac->fuel_onboard,
            'fuelType' => (int) $ac->fleet->fuel_type,
        ];
    }

    /**
     * @return array{icao: string, name: string}|null
     */
    protected function airport(?Airport $airport): ?array
    {
        return $airport ? ['icao' => $airport->identifier, 'name' => $airport->name] : null;
    }

    /**
     * Whether each aircraft has a filed flight ('filed') or is flying it ('flying').
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    protected function activeFlights(array $ids, bool $isRental): array
    {
        if ($ids === []) {
            return [];
        }

        return Pirep::query()
            ->where('is_rental', $isRental)
            ->whereIn('aircraft_id', $ids)
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->pluck('state', 'aircraft_id')
            ->map(fn ($state) => (int) $state === PirepState::IN_PROGRESS ? 'flying' : 'filed')
            ->all();
    }
}
