<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Airport;
use App\Models\Enums\MaintenanceCosts;
use App\Models\Enums\MaintenanceTypes;
use App\Models\Fleet;
use App\Services\Aircraft\CalcMaintenanceQuote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalcMaintenanceQuoteTest extends TestCase
{
    use RefreshDatabase;

    protected CalcMaintenanceQuote $quote;
    protected Fleet $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->quote = $this->app->make(CalcMaintenanceQuote::class);
        $this->fleet = Fleet::factory()->create(['size' => 'M']);
    }

    public function test_general_maintenance_scales_with_airframe_wear(): void
    {
        $ok = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'wear' => 80]);
        $worn = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'wear' => 60]);
        $bad = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'wear' => 40]);

        $this->assertEquals(MaintenanceCosts::CostGeneral, $this->quote->execute($ok, MaintenanceTypes::GeneralMaintenance));
        $this->assertEquals(MaintenanceCosts::CostGeneral * 1.75, $this->quote->execute($worn, MaintenanceTypes::GeneralMaintenance));
        $this->assertEquals(MaintenanceCosts::CostGeneral * 2.75, $this->quote->execute($bad, MaintenanceTypes::GeneralMaintenance));
    }

    public function test_engine_maintenance_uses_the_engines_wear(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'wear' => 100]);
        $engine = AircraftEngine::factory()->create(['aircraft_id' => $aircraft->id, 'wear' => 50]);

        $this->assertEquals(MaintenanceCosts::CostEngine * 1.75, $this->quote->execute($aircraft, MaintenanceTypes::EngineMaintenance, $engine));
    }

    public function test_checks_are_not_scaled(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'wear' => 10]);

        $this->assertEquals(MaintenanceCosts::CostTBOMedium, $this->quote->execute($aircraft, MaintenanceTypes::MaintenanceTBO));
        $this->assertEquals(MaintenanceCosts::CostAnnual, $this->quote->execute($aircraft, MaintenanceTypes::Annual));
    }

    public function test_available_at_hubs_and_medium_airports(): void
    {
        $at = fn (array $airport) => Aircraft::factory()->create([
            'fleet_id' => $this->fleet->id,
            'current_airport_id' => Airport::factory()->create($airport)->id,
        ]);

        $this->assertTrue($this->quote->availableAt($at(['is_hub' => true, 'size' => 1])));
        $this->assertTrue($this->quote->availableAt($at(['is_hub' => false, 'size' => 3])));
        $this->assertFalse($this->quote->availableAt($at(['is_hub' => false, 'size' => 2])));
    }
}
