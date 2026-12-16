<?php

namespace Database\Factories;

use App\Models\Airport;
use App\Models\Trip;
use App\Models\TripStop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 *  @extends Factory<TripStop>
 */
class TripStopFactory extends Factory
{
    protected $model = TripStop::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'position' => 0,
            'airport_id' => Airport::factory(),
        ];
    }
}
