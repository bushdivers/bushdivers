<?php

namespace Tests\Unit\Models;

use App\Models\Fleet;
use Tests\TestCase;

class FleetDisplayNameTest extends TestCase
{
    public function test_prefixes_the_manufacturer(): void
    {
        $this->assertSame('Cessna Grand Caravan', Fleet::make()->forceFill(['manufacturer' => 'Cessna', 'name' => 'Grand Caravan'])->displayName());
    }

    public function test_does_not_repeat_the_manufacturer(): void
    {
        $this->assertSame('ATR 42-600', Fleet::make()->forceFill(['manufacturer' => 'ATR', 'name' => 'ATR 42-600'])->displayName());
    }
}
