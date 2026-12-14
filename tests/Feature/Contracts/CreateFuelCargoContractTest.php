<?php

namespace Tests\Feature\Contracts;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\FuelType;
use App\Models\Enums\WeightConsts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateFuelCargoContractTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $departure;
    protected Airport $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->departure = Airport::factory()->create(['identifier' => 'AYMH', 'is_hub' => false, 'lat' => -5.83, 'lon' => 144.3]);
        $this->departure->avgas_qty = 500;
        $this->departure->jetfuel_qty = 0;
        $this->departure->save();
        $this->destination = Airport::factory()->create(['identifier' => 'AYGD', 'is_hub' => false, 'lat' => -6.65, 'lon' => 145.1]);
        $this->user = User::factory()->create(['current_airport_id' => $this->departure->id]);
    }

    protected function create(array $body)
    {
        return $this->actingAs($this->user)->post(route('contracts.fuel'), $body + [
            'destination' => 'AYGD',
            'fuel_type' => FuelType::AVGAS,
        ]);
    }

    public function test_creates_a_fuel_contract_weighed_on_the_server(): void
    {
        $this->create(['qty' => 100])->assertSessionHas('success');

        $contract = Contract::where('is_fuel', true)->sole();
        $this->assertEquals(round(100 * WeightConsts::AVGAS_WEIGHT), $contract->cargo_qty);
        $this->assertEquals(100, $contract->fuel_qty);
        $this->assertEquals(400, $this->departure->refresh()->avgas_qty);
    }

    public function test_ignores_a_weight_sent_by_the_browser(): void
    {
        $this->create(['qty' => 1, 'weight' => 9999])->assertSessionHas('success');

        $this->assertEquals(round(WeightConsts::AVGAS_WEIGHT), Contract::where('is_fuel', true)->sole()->cargo_qty);
    }

    public function test_cannot_take_more_fuel_than_is_for_sale(): void
    {
        $this->create(['qty' => 501])->assertSessionHas('error', 'Not enough fuel for sale here');
        $this->create(['qty' => 1, 'fuel_type' => FuelType::JET])->assertSessionHas('error');

        $this->assertDatabaseMissing('contracts', ['is_fuel' => true]);
        $this->assertEquals(500, $this->departure->refresh()->avgas_qty);
    }

    public function test_untracked_stock_has_no_limit(): void
    {
        $this->departure->avgas_qty = null;
        $this->departure->save();

        $this->create(['qty' => 5000])->assertSessionHas('success');
    }

    public function test_validates_quantity_and_fuel_type(): void
    {
        $this->create(['qty' => 0])->assertSessionHasErrors('qty');
        $this->create(['qty' => 1.5])->assertSessionHasErrors('qty');
        $this->create(['qty' => 10, 'fuel_type' => 3])->assertSessionHasErrors('fuel_type');

        $this->assertDatabaseMissing('contracts', ['is_fuel' => true]);
    }
}
