<?php

namespace Tests\Feature\General;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Airport $here;

    protected function setUp(): void
    {
        parent::setUp();
        $this->here = Airport::factory()->hub()->create([
            'identifier' => 'AYPY', 'name' => 'Jacksons International', 'lat' => -9.44338, 'lon' => 147.22005,
        ]);
        $this->user = User::factory()->create(['name' => 'Russ West', 'current_airport_id' => $this->here->id]);
    }

    protected function search(string $q): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user)->getJson('/api/search?q='.urlencode($q))->assertOk();
    }

    public function test_finds_airports_by_icao_then_name_nearest_first(): void
    {
        Airport::factory()->create(['identifier' => 'AYMR', 'name' => 'Moro', 'lat' => -6.36, 'lon' => 143.23]);
        Airport::factory()->create(['identifier' => 'AYMH', 'name' => 'Mount Hagen', 'lat' => -5.83, 'lon' => 144.30]);
        Airport::factory()->create(['identifier' => 'PAMR', 'name' => 'Aymara Field', 'lat' => 61, 'lon' => -149]);

        $airports = $this->search('aym')->json('airports');

        $this->assertSame(['AYMH', 'AYMR', 'PAMR'], array_column($airports, 'identifier'));
        $this->assertSame('Mount Hagen', $airports[0]['name']);
    }

    public function test_leaves_out_closed_airports_and_third_party_ones_the_pilot_hides(): void
    {
        Airport::factory()->create(['identifier' => 'AYMA', 'closed' => true]);
        Airport::factory()->create(['identifier' => 'AYMB', 'is_thirdparty' => true]);
        Airport::factory()->create(['identifier' => 'AYMC']);

        $this->assertSame(['AYMC'], array_column($this->search('AYM')->json('airports'), 'identifier'));
    }

    public function test_finds_fleet_and_own_aircraft_but_not_other_pilots(): void
    {
        $other = User::factory()->create();
        Aircraft::factory()->atAirport($this->here)->create(['registration' => 'P2-BDA', 'owner_id' => 0]);
        Aircraft::factory()->atAirport($this->here)->create(['registration' => 'P2-BDB', 'owner_id' => $this->user->id]);
        Aircraft::factory()->atAirport($this->here)->create(['registration' => 'P2-BDC', 'owner_id' => $other->id]);
        Aircraft::factory()->atAirport($this->here)->create(['registration' => 'P2-BDD', 'owner_id' => null]);

        $aircraft = $this->search('p2-bd')->json('aircraft');

        $this->assertSame(['P2-BDA', 'P2-BDB'], array_column($aircraft, 'registration'));
        $this->assertSame('AYPY', $aircraft[0]['location']);
        $this->assertFalse($aircraft[0]['isMine']);
        $this->assertTrue($aircraft[1]['isMine']);
    }

    public function test_finds_pilots_by_pilot_id(): void
    {
        $pilot = User::factory()->create(['name' => 'Amelia Earhart']);

        // Just the number needs two characters, so "07" for pilot 7.
        foreach (['BDV'.sprintf('%04d', $pilot->id), sprintf('%02d', $pilot->id), 'bdv'.$pilot->id] as $q) {
            $pilots = $this->search($q)->json('pilots');
            $this->assertContains($pilot->id, array_column($pilots, 'id'), $q);
        }
        $this->assertSame('Amelia E', collect($this->search('BDV'.$pilot->id)->json('pilots'))
            ->firstWhere('id', $pilot->id)['name']);
    }

    public function test_finds_pilots_by_first_name_and_initial_but_never_the_surname(): void
    {
        User::factory()->create(['name' => 'Amelia Earhart']);

        $this->assertSame(['Amelia E'], array_column($this->search('ame')->json('pilots'), 'name'));
        $this->assertSame(['Amelia E'], array_column($this->search('Amelia E')->json('pilots'), 'name'));
        $this->assertSame([], $this->search('Amelia Ear')->json('pilots'));
        $this->assertSame([], $this->search('Earhart')->json('pilots'));
    }

    public function test_leaves_out_inactive_pilots(): void
    {
        User::factory()->create(['name' => 'Amelia Earhart', 'is_active' => false]);

        $this->assertSame([], $this->search('Amelia')->json('pilots'));
    }

    public function test_returns_at_most_five_of_each(): void
    {
        foreach (range(1, 7) as $i) {
            Airport::factory()->create(['identifier' => "AYZ{$i}"]);
        }

        $this->assertCount(5, $this->search('AYZ')->json('airports'));
    }

    public function test_needs_two_characters_and_a_signed_in_pilot(): void
    {
        $this->actingAs($this->user)->getJson('/api/search?q=a')->assertUnprocessable();
        auth()->logout();
        $this->getJson('/api/search?q=aym')->assertUnauthorized();
    }
}
