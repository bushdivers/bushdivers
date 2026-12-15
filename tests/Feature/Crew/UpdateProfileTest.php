<?php

namespace Tests\Feature\Crew;

use App\Models\Enums\SimType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        // fresh(), so every column is loaded, as it is for a signed-in request.
        $this->user = User::factory()->create(['email' => 'russ@example.com', 'opt_in' => true])->fresh();
    }

    /** @return array<string, mixed> */
    private function valid(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Russ West',
            'email' => 'russ@example.com',
            'password' => '',
            'bio' => 'Happiest on gravel.',
            'country' => 'United Kingdom',
            'simulator' => 'fs24',
            'discord_username' => 'russ_flies',
            'msfs_username' => '',
            'volanta_username' => '',
            'profile_public' => false,
            'allow_thirdparty_airport' => true,
            'allow_thirdparty_hub' => false,
        ], $overrides);
    }

    public function test_edit_shows_the_pilots_own_settings_and_makes_a_tracker_key(): void
    {
        $this->user->forceFill(['simulator' => SimType::MSFS2020])->save();

        $this->actingAs($this->user)->get('/profile/edit')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/ProfileEdit')
                ->where('profile.email', 'russ@example.com')
                ->where('profile.simulator', 'fs20')
                ->where('profile.profile_public', true)
                ->where('apiToken', fn ($token) => is_string($token) && $token !== '')
                ->has('simulators', 2));
    }

    public function test_saves_the_profile_and_shows_it(): void
    {
        $this->actingAs($this->user)->put('/profile', $this->valid())
            ->assertRedirect("/pilots/{$this->user->id}");

        $user = $this->user->fresh();
        $this->assertSame('Happiest on gravel.', $user->bio);
        $this->assertSame(SimType::MSFS2024, $user->simulator);
        $this->assertFalse($user->profile_public);
        $this->assertTrue((bool) $user->allow_thirdparty_airport);
        $this->assertNull($user->msfs_username);
        $this->assertTrue((bool) $user->opt_in, 'email opt-in is not on this form');
    }

    public function test_changes_the_password_only_when_given(): void
    {
        $old = $this->user->password;
        $this->actingAs($this->user)->put('/profile', $this->valid());
        $this->assertSame($old, $this->user->fresh()->password);

        $this->actingAs($this->user)->put('/profile', $this->valid(['password' => 'new-secret']));
        $this->assertTrue(Hash::check('new-secret', $this->user->fresh()->password));
    }

    public function test_rejects_a_taken_email_a_long_bio_and_an_unknown_simulator(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs($this->user)->put('/profile', $this->valid([
            'email' => 'taken@example.com',
            'bio' => str_repeat('a', 281),
            'simulator' => 'xp12',
        ]))->assertSessionHasErrors(['email', 'bio', 'simulator']);
    }
}
