<?php

namespace Tests\Unit\Models;

use App\Models\Aircraft;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AircraftOwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_zero_is_the_fleet_not_one_for_sale(): void
    {
        $fleet = Aircraft::factory()->create(['owner_id' => Aircraft::FLEET_OWNER]);
        $forSale = Aircraft::factory()->create(['owner_id' => null]);
        $owned = Aircraft::factory()->create(['owner_id' => User::factory()->create()->id]);

        $this->assertTrue($fleet->fresh()->ownedByFleet());
        $this->assertFalse($forSale->fresh()->ownedByFleet());
        $this->assertFalse($owned->fresh()->ownedByFleet());

        $this->assertSame([$fleet->id], Aircraft::isFleet()->pluck('id')->all());
        $this->assertSame([$owned->id], Aircraft::isPrivate()->pluck('id')->all());
    }
}
