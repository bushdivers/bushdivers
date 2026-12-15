<?php

namespace Tests\Feature\Crew;

use App\Models\Airport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowJumpseatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('db:seed --class=RankSeeder');
    }

    public function test_hubs_are_listed_nearest_first_with_their_fares(): void
    {
        $moro = Airport::factory()->create(['identifier' => 'AYMR', 'lat' => -6.36188, 'lon' => 143.23070]);
        Airport::factory()->hub()->create(['identifier' => 'AYMH', 'lat' => -5.82781, 'lon' => 144.29953]);
        Airport::factory()->hub()->create(['identifier' => 'AYPY', 'lat' => -9.44338, 'lon' => 147.22005]);
        $user = User::factory()->create(['current_airport_id' => $moro->id]);

        $this->actingAs($user)->get('/jumpseat')
            ->assertOk()
            ->assertInertia(
                fn (Assert $page) => $page
                ->component('Crew/Jumpseat', false)
                ->where('user.location.identifier', 'AYMR')
                ->has('hubs', 2)
                ->where('hubs.0.identifier', 'AYMH')
                ->where('hubs.1.identifier', 'AYPY')
                ->where('hubs.0.fare', fn ($fare) => $fare > 0)
            );
    }

    public function test_hubs_are_free_from_a_hub_and_the_current_one_is_left_out(): void
    {
        $jacksons = Airport::factory()->hub()->create(['identifier' => 'AYPY']);
        Airport::factory()->hub()->create(['identifier' => 'AYMH']);
        $user = User::factory()->create(['current_airport_id' => $jacksons->id]);

        $this->actingAs($user)->get('/jumpseat')
            ->assertInertia(
                fn (Assert $page) => $page
                ->has('hubs', 1)
                ->where('hubs.0.identifier', 'AYMH')
                ->where('hubs.0.fare', fn ($fare) => (float) $fare === 0.0)
            );
    }
}
