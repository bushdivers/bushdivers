<?php

namespace Tests\Unit\Services\Dispatch;

use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\Enums\WeightConsts;
use App\Services\Dispatch\CalcCargoWeight;
use App\Services\Dispatch\CalcPassengerCount;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Dispatch passes Eloquent contracts (cargo_type cast to the enum); the
 * tracker's dispatch endpoint passes raw rows (cargo_type an int). Both
 * must give the same payload.
 */
class CalcPayloadTest extends TestCase
{
    public function test_models_cargo_weight_counts_people_at_the_standard_weight(): void
    {
        $this->assertSame(500 + 3 * WeightConsts::PERSON_WEIGHT, app(CalcCargoWeight::class)->execute($this->models()));
    }

    public function test_rows_cargo_weight_counts_people_at_the_standard_weight(): void
    {
        $this->assertSame(500 + 3 * WeightConsts::PERSON_WEIGHT, app(CalcCargoWeight::class)->execute($this->rows()));
    }

    public function test_cargo_only_weight_leaves_passengers_out(): void
    {
        $this->assertSame(500.0, app(CalcCargoWeight::class)->execute($this->models(), false));
        $this->assertSame(500.0, app(CalcCargoWeight::class)->execute($this->rows(), false));
    }

    public function test_passenger_count(): void
    {
        $this->assertSame(3, app(CalcPassengerCount::class)->execute($this->models()));
        $this->assertSame(3, app(CalcPassengerCount::class)->execute($this->rows()));
    }

    public function test_empty_load(): void
    {
        $this->assertSame(0.0, app(CalcCargoWeight::class)->execute(collect()));
        $this->assertSame(0, app(CalcPassengerCount::class)->execute(collect()));
    }

    /** 300 lb + 200 lb of cargo, and 2 + 1 passengers. */
    private function models(): Collection
    {
        return collect([
            [CargoType::Cargo, 300], [CargoType::Passenger, 2], [CargoType::Cargo, 200], [CargoType::Passenger, 1],
        ])->map(fn ($c) => (new Contract())->forceFill(['cargo_type' => $c[0], 'cargo_qty' => $c[1]]));
    }

    private function rows(): Collection
    {
        return collect([[1, 300], [2, 2], [1, 200], [2, 1]])
            ->map(fn ($c) => (object) ['cargo_type' => $c[0], 'cargo_qty' => $c[1]]);
    }
}
