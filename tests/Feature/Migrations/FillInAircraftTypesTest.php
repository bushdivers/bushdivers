<?php

namespace Tests\Feature\Migrations;

use App\Models\Enums\AircraftType;
use App\Models\Fleet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FillInAircraftTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_fills_in_unset_types_and_leaves_set_ones(): void
    {
        $caravan = Fleet::factory()->create(['type' => 'C208']);
        $caravan->forceFill(['aircraft_type' => AircraftType::OTHER])->save();
        $chosen = Fleet::factory()->create(['type' => 'C172']);
        $chosen->forceFill(['aircraft_type' => AircraftType::PISTON_TWIN])->save();
        $unknown = Fleet::factory()->create(['type' => 'ZZZZ']);
        $unknown->forceFill(['aircraft_type' => AircraftType::OTHER])->save();

        (require database_path('migrations/2026_12_15_140000_fill_in_aircraft_types.php'))->up();

        $this->assertSame(AircraftType::TURBOPROP_SINGLE, $caravan->fresh()->aircraft_type);
        $this->assertSame(AircraftType::PISTON_TWIN, $chosen->fresh()->aircraft_type);
        $this->assertSame(AircraftType::OTHER, $unknown->fresh()->aircraft_type);
    }
}
