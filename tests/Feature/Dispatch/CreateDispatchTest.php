<?php

namespace Tests\Feature\Dispatch;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\FuelType;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\Tour;
use App\Models\TourAircraft;
use App\Models\TourUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Aircraft $aircraftOrigin;
    protected Aircraft $aircraftDestination;

    protected Airport $origin;
    protected Airport $destination;
    protected Airport $alternate;
    protected FleetVariant $variantOrigin;
    protected FleetVariant $variantDestination;

    protected function cancelPirep(): void
    {
        $response = $this->actingAs($this->user)->post(route('dispatch.cancel'), ['pirep' => Pirep::where('user_id', $this->user->id)->orderBy('created_at', 'desc')->first()->id]); // Don't validate result
        $response->assertSessionHas('success');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->origin = Airport::factory()->create(['identifier' => 'YSSY', 'is_hub' => false]);
        $this->destination = Airport::factory()->create(['identifier' => 'YMML', 'is_hub' => false]);

        $fleet = Fleet::factory()->create(['fuel_type' => FuelType::AVGAS, 'type' => 'AA01']);
        $this->aircraftOrigin = Aircraft::factory()->create(['fleet_id' => $fleet->id, 'registration' => 'VH-XYZ', 'fuel_onboard' => 0, 'current_airport_id' => $this->origin]);
        $this->variantOrigin = $fleet->variants()->first();
        $fleet = Fleet::factory()->create(['fuel_type' => FuelType::JET, 'type' => 'AA02']);
        $this->aircraftDestination = Aircraft::factory()->create(['fleet_id' => $fleet->id, 'registration' => 'VH-ABC', 'fuel_onboard' => 0, 'current_airport_id' => $this->destination]);
        $this->variantDestination = $fleet->variants()->first();

        $this->user = User::factory()->create(['current_airport_id' => $this->origin->id]);
    }

    public function test_authentication_required(): void
    {
        $response = $this->post(route('dispatch.create'));
        $response->assertRedirectToRoute('login');
    }

    public function test_aircraft_location(): void
    {
        $body = [
            'aircraft' => $this->aircraftDestination->registration,
            'fleet_variant_id' => $this->variantDestination->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('error');

        $body['aircraft'] = $this->aircraftOrigin->registration;
        $body['fleet_variant_id'] = $this->variantOrigin->id;
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('success');
    }

    public function test_aircraft_owner(): void
    {
        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $this->aircraftOrigin->owner_id = User::factory()->create()->id;
        $this->aircraftOrigin->save();
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('error');

        $this->aircraftOrigin->owner_id = $this->user->id;
        $this->aircraftOrigin->save();
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('success');

        $this->cancelPirep();

        $this->aircraftOrigin->owner_id = 0;
        $this->aircraftOrigin->save();
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('success');
    }

    public function test_avgas_refuel(): void
    {
        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 100,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $this->user->current_airport_id = $this->origin->id;
        $this->user->save();

        $this->origin->avgas_qty = 0;
        $this->origin->jetfuel_qty = 150;
        $this->origin->save();

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('error');

        $this->origin->avgas_qty = 105;
        $this->origin->jetfuel_qty = 0;
        $this->origin->save();
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('success');
    }

    public function test_jetfuel_refuel(): void
    {
        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 100,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $this->user->current_airport_id = $this->origin->id;
        $this->user->save();

        $this->aircraftOrigin->fleet->fuel_type = FuelType::JET;
        $this->aircraftOrigin->fleet->save();

        $this->origin->avgas_qty = 150;
        $this->origin->jetfuel_qty = 0;
        $this->origin->save();

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('error');

        $this->origin->avgas_qty = 0;
        $this->origin->jetfuel_qty = 200;
        $this->origin->save();
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);

        $response->assertSessionHas('success');



    }

    public function test_invalid_variant_rejected(): void
    {
        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantDestination->id, // belongs to a different fleet
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('error');
    }

    public function test_variant_stored_on_pirep(): void
    {
        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('success');

        $pirep = Pirep::where('user_id', $this->user->id)->latest()->first();
        $this->assertEquals($this->variantOrigin->id, $pirep->fleet_variant_id);
    }

    public function test_aircraft_remembers_variant_after_dispatch(): void
    {
        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $this->actingAs($this->user)->post(route('dispatch.create'), $body);

        $this->assertDatabaseHas('aircraft', [
            'id' => $this->aircraftOrigin->id,
            'fleet_variant_id' => $this->variantOrigin->id,
        ]);
    }

    public function test_rental_remembers_variant_after_dispatch(): void
    {
        $fleet = Fleet::factory()->create(['fuel_type' => FuelType::AVGAS, 'type' => 'RN01']);
        $variant = $fleet->variants()->first();
        $rental = \App\Models\Rental::factory()->create([
            'fleet_id' => $fleet->id,
            'user_id' => $this->user->id,
            'registration' => 'VH-RNT',
            'current_airport_id' => $this->origin->id,
            'rental_airport_id' => $this->origin->id,
            'fuel_onboard' => 0,
        ]);

        $body = [
            'aircraft' => $rental->registration,
            'fleet_variant_id' => $variant->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        $this->actingAs($this->user)->post(route('dispatch.create'), $body);

        $this->assertDatabaseHas('rentals', [
            'id' => $rental->id,
            'fleet_variant_id' => $variant->id,
        ]);
    }

    public function test_shared_contract_cannot_be_dispatched_by_multiple_users(): void
    {
        $contract = Contract::factory()->create([
            'current_airport_id' => $this->origin->id,
            'dep_airport_id' => $this->origin->id,
            'arr_airport_id' => $this->destination->id,
            'is_shared' => true,
            'is_available' => true,
        ]);

        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => false,
            'tour' => null,
            'cargo' => [$contract->id],
        ];

        // First user dispatches the contract successfully
        $response = $this->actingAs($this->user)->post(route('dispatch.create'), $body);
        $response->assertSessionHas('success');

        $contract->refresh();
        $this->assertEquals(0, $contract->is_available);
        $this->assertNotNull($contract->user_id);
        $this->assertEquals($this->user->id, $contract->user_id);

        // Second user cannot dispatch the same contract
        $otherUser = User::factory()->create(['current_airport_id' => $this->origin->id]);
        $otherAircraft = Aircraft::factory()->create([
            'fleet_id' => $this->aircraftOrigin->fleet_id,
            'registration' => 'VH-OTR',
            'fuel_onboard' => 0,
            'current_airport_id' => $this->origin->id,
            'owner_id' => 0,
        ]);

        $otherBody = [
            'aircraft' => $otherAircraft->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => false,
            'tour' => null,
            'cargo' => [$contract->id],
        ];

        $response = $this->actingAs($otherUser)->post(route('dispatch.create'), $otherBody);
        $response->assertSessionHas('error');
    }

    public function test_fuel_is_charged_at_the_airport_price_not_the_requested_one(): void
    {
        $this->aircraftOrigin->owner_id = $this->user->id;
        $this->aircraftOrigin->save();

        $this->origin->avgas_qty = 500;
        $this->origin->avgas_price = 6.50;
        $this->origin->save();

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 100,
            'fuel_price' => 0.01,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::FlightFeesFuel,
            'total' => -650.00,
        ]);
    }

    public function test_fuel_outside_the_tanks_is_refused_and_not_paid_for(): void
    {
        $this->aircraftOrigin->owner_id = $this->user->id;
        $this->aircraftOrigin->fuel_onboard = 50;
        $this->aircraftOrigin->save();

        $this->origin->avgas_qty = 500;
        $this->origin->avgas_price = 7.00;
        $this->origin->save();

        $body = [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];

        foreach ([-100000, $this->variantOrigin->fuel_capacity + 1, 'lots', null] as $fuel) {
            $response = $this->actingAs($this->user)->post(route('dispatch.create'), [...$body, 'fuel' => $fuel]);
            $response->assertSessionHas('error');
        }

        $this->assertDatabaseMissing('user_accounts', ['user_id' => $this->user->id]);
        $this->assertDatabaseCount('pireps', 0);
        $this->assertEquals(50, $this->aircraftOrigin->fresh()->fuel_onboard);
    }

    public function test_fuel_for_a_fleet_aircraft_is_a_company_cost(): void
    {
        $this->origin->avgas_qty = 500;
        $this->origin->avgas_price = 6.50;
        $this->origin->save();

        $response = $this->actingAs($this->user)->post(route('dispatch.create'), [
            'aircraft' => $this->aircraftOrigin->registration,
            'fleet_variant_id' => $this->variantOrigin->id,
            'fuel' => 100,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('account_ledgers', [
            'transaction_type' => AirlineTransactionTypes::FuelFees,
            'total' => -650.00,
        ]);
        $this->assertDatabaseMissing('user_accounts', ['user_id' => $this->user->id]);
    }

    /** A tour that allows the origin aircraft's type, optionally joined by the pilot. */
    protected function tourFor(bool $joined = true, bool $completed = false): Tour
    {
        $tour = Tour::factory()->create(['start_airport_id' => $this->origin->id]);
        TourAircraft::factory()->create(['tour_id' => $tour->id, 'fleet_id' => $this->aircraftOrigin->fleet_id]);
        if ($joined) {
            TourUser::factory()->create([
                'tour_id' => $tour->id,
                'user_id' => $this->user->id,
                'next_airport_id' => $this->destination->id,
                'is_completed' => $completed,
            ]);
        }

        return $tour;
    }

    /** @return array<string, mixed> */
    protected function tourBody(Tour $tour, string $registration, int $variantId): array
    {
        return [
            'aircraft' => $registration,
            'fleet_variant_id' => $variantId,
            'fuel' => 0,
            'fuel_price' => 1.00,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => $tour->id,
        ];
    }

    public function test_tour_flight_in_an_owned_eligible_aircraft_is_dispatched(): void
    {
        $tour = $this->tourFor();
        $this->aircraftOrigin->update(['owner_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->tourBody($tour, 'VH-XYZ', $this->variantOrigin->id))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('pireps', ['user_id' => $this->user->id, 'tour_id' => $tour->id]);
    }

    public function test_tour_flight_in_a_rented_eligible_aircraft_is_dispatched(): void
    {
        $tour = $this->tourFor();
        $rental = Rental::factory()->create([
            'fleet_id' => $this->aircraftOrigin->fleet_id,
            'user_id' => $this->user->id,
            'registration' => 'VH-RNT',
            'current_airport_id' => $this->origin->id,
            'rental_airport_id' => $this->origin->id,
            'fuel_onboard' => 0,
        ]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->tourBody($tour, $rental->registration, $this->variantOrigin->id))
            ->assertSessionHas('success');
    }

    public function test_fleet_aircraft_cannot_fly_a_tour(): void
    {
        $tour = $this->tourFor();

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->tourBody($tour, 'VH-XYZ', $this->variantOrigin->id))
            ->assertSessionHas('error', 'Fleet aircraft cannot fly tours');
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_ineligible_aircraft_type_cannot_fly_a_tour(): void
    {
        $tour = $this->tourFor();
        $other = Fleet::factory()->create(['fuel_type' => FuelType::AVGAS, 'type' => 'AA03']);
        Aircraft::factory()->create([
            'fleet_id' => $other->id,
            'registration' => 'VH-OWN',
            'owner_id' => $this->user->id,
            'fuel_onboard' => 0,
            'current_airport_id' => $this->origin->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->tourBody($tour, 'VH-OWN', $other->variants()->first()->id))
            ->assertSessionHas('error', 'This aircraft type is not eligible for ' . $tour->title);
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_tour_must_be_one_the_pilot_is_flying(): void
    {
        $this->aircraftOrigin->update(['owner_id' => $this->user->id]);

        foreach ([$this->tourFor(joined: false), $this->tourFor(completed: true)] as $tour) {
            $this->actingAs($this->user)
                ->post(route('dispatch.create'), $this->tourBody($tour, 'VH-XYZ', $this->variantOrigin->id))
                ->assertSessionHas('error', 'You are not flying this tour');
        }
        $this->assertDatabaseCount('pireps', 0);
    }

    protected function emptyBody(string $registration, int $variantId): array
    {
        return [
            'aircraft' => $registration,
            'fleet_variant_id' => $variantId,
            'fuel' => 0,
            'destination' => $this->destination->identifier,
            'is_empty' => true,
            'tour' => null,
        ];
    }

    protected function rental(array $attributes): Rental
    {
        $fleet = Fleet::factory()->create(['fuel_type' => FuelType::AVGAS, 'type' => 'RN02']);

        return Rental::factory()->create([
            'fleet_id' => $fleet->id,
            'registration' => 'VH-RNX',
            'current_airport_id' => $this->origin->id,
            'rental_airport_id' => $this->origin->id,
            'fuel_onboard' => 0,
            ...$attributes,
        ]);
    }

    public function test_someone_elses_rental_cannot_be_flown(): void
    {
        $rental = $this->rental(['user_id' => User::factory()->create()->id]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->emptyBody($rental->registration, $rental->fleet->variants()->first()->id))
            ->assertSessionHas('error', 'Aircraft not found');
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_a_returned_rental_cannot_be_flown(): void
    {
        $rental = $this->rental(['user_id' => $this->user->id, 'is_active' => false]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->emptyBody($rental->registration, $rental->fleet->variants()->first()->id))
            ->assertSessionHas('error', 'Aircraft not found');
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_an_unknown_registration_is_refused(): void
    {
        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->emptyBody('VH-NOPE', $this->variantOrigin->id))
            ->assertSessionHas('error', 'Aircraft not found');
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_missing_fields_are_refused_with_a_message(): void
    {
        $this->actingAs($this->user)
            ->post(route('dispatch.create'), ['fuel' => 0])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_a_second_flight_cannot_be_dispatched_while_one_is_open(): void
    {
        $this->aircraftOrigin->update(['owner_id' => $this->user->id]);
        $body = $this->emptyBody('VH-XYZ', $this->variantOrigin->id);

        $this->actingAs($this->user)->post(route('dispatch.create'), $body)->assertSessionHas('success');
        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $body)
            ->assertSessionHas('error', 'You already have a flight dispatched');
        $this->assertDatabaseCount('pireps', 1);
    }

    public function test_a_contract_at_another_airport_cannot_be_carried(): void
    {
        $this->aircraftOrigin->update(['owner_id' => $this->user->id]);
        $contract = Contract::factory()->create([
            'current_airport_id' => $this->destination->id,
            'dep_airport_id' => $this->destination->id,
            'arr_airport_id' => $this->origin->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), [...$this->emptyBody('VH-XYZ', $this->variantOrigin->id), 'is_empty' => false, 'cargo' => [$contract->id]])
            ->assertSessionHas('error', 'One or more selected contracts are not at YSSY');
        $this->assertDatabaseCount('pireps', 0);
    }

    public function test_a_completed_or_flying_contract_cannot_be_carried(): void
    {
        $this->aircraftOrigin->update(['owner_id' => $this->user->id]);
        $attributes = [
            'current_airport_id' => $this->origin->id,
            'dep_airport_id' => $this->origin->id,
            'arr_airport_id' => $this->destination->id,
            'user_id' => $this->user->id,
        ];
        $completed = Contract::factory()->create([...$attributes, 'is_completed' => true]);
        $flying = Contract::factory()->create([...$attributes, 'active_pirep' => Pirep::factory()->create()->id]);

        foreach ([$completed, $flying] as $contract) {
            $this->actingAs($this->user)
                ->post(route('dispatch.create'), [...$this->emptyBody('VH-XYZ', $this->variantOrigin->id), 'is_empty' => false, 'cargo' => [$contract->id]])
                ->assertSessionHas('error', 'One or more selected contracts are no longer available.');
        }
        $this->assertDatabaseCount('pireps', 1); // the flying contract's own flight
    }

    public function test_an_empty_flight_ignores_cargo_left_in_the_request(): void
    {
        $this->aircraftOrigin->update(['owner_id' => $this->user->id]);
        $elsewhere = Contract::factory()->create([
            'current_airport_id' => $this->destination->id,
            'dep_airport_id' => $this->destination->id,
            'arr_airport_id' => $this->origin->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), [...$this->emptyBody('VH-XYZ', $this->variantOrigin->id), 'cargo' => [$elsewhere->id]])
            ->assertSessionHas('success');
        $this->assertDatabaseCount('pirep_cargos', 0);
        $this->assertNull($elsewhere->fresh()->active_pirep);
    }
}
