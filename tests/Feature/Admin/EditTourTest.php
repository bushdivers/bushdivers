<?php

namespace Tests\Feature\Admin;

use App\Models\Enums\TourDifficulty;
use App\Models\Role;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditTourTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Tour $tour;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->admin->roles()->attach(Role::factory()->create(['role' => 'tour_admin']));
        $this->tour = Tour::factory()->create();
        $this->tour->load('startingAirport');
    }

    /** @param array<string, mixed> $changes */
    protected function edit(array $changes): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->post(route('admin.tours.edit', ['id' => $this->tour->id]), [
            'title' => $this->tour->title,
            'description' => $this->tour->description,
            'start' => $this->tour->startingAirport->identifier,
            ...$changes,
        ]);
    }

    public function test_sets_region_difficulty_and_tags(): void
    {
        $this->edit(['region' => 'Oceania', 'difficulty' => 'Hard', 'tags' => ' STOL strips, , Floats OK '])
            ->assertSessionHas('success');

        $this->tour->refresh();
        $this->assertSame('Oceania', $this->tour->region);
        $this->assertSame(TourDifficulty::HARD, $this->tour->difficulty);
        $this->assertSame(['STOL strips', 'Floats OK'], $this->tour->tags);
    }

    public function test_blank_values_clear_them(): void
    {
        $this->tour->forceFill(['region' => 'Oceania', 'difficulty' => 'Hard', 'tags' => ['STOL strips']])->save();

        $this->edit(['region' => '', 'difficulty' => '', 'tags' => '']);

        $this->tour->refresh();
        $this->assertNull($this->tour->region);
        $this->assertNull($this->tour->difficulty);
        $this->assertNull($this->tour->tags);
    }

    public function test_rejects_an_unknown_difficulty(): void
    {
        $this->edit(['difficulty' => 'Impossible'])->assertSessionHasErrors('difficulty');
    }

    public function test_saves_a_description_longer_than_255_characters(): void
    {
        $about = trim(str_repeat('Short, sloping strips and fast-changing weather. ', 20));

        $this->edit(['description' => $about])->assertSessionHas('success');

        $this->assertSame($about, $this->tour->refresh()->description);
    }

    public function test_rejects_a_description_over_5000_characters(): void
    {
        $this->edit(['description' => str_repeat('a', 5001)])->assertSessionHasErrors('description');
    }
}
