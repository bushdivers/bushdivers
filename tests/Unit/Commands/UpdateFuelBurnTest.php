<?php

namespace Tests\Unit\Commands;

use App\Services\Aircraft\UpdateFleetFuelBurn;
use Tests\TestCase;

class UpdateFuelBurnTest extends TestCase
{
    public function test_updates_the_fuel_burn_and_reports_how_many(): void
    {
        $this->mock(UpdateFleetFuelBurn::class)
            ->shouldReceive('execute')->once()->andReturn(3);

        $this->artisan('va:update-fuel-burn')
            ->expectsOutput('Updated the fuel burn of 3 aircraft types')
            ->assertExitCode(0);
    }
}
