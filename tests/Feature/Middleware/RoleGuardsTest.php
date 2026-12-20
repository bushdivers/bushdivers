<?php

namespace Tests\Feature\Middleware;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The admin, staff and role:* guards, checked with one route each, and a
 * check that no admin route was left without one.
 */
class RoleGuardsTest extends TestCase
{
    use RefreshDatabase;

    private const REFUSED = 'You are not authorised';

    public function test_every_admin_route_has_a_guard(): void
    {
        $unguarded = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'admin'))
            ->reject(fn ($route) => collect($route->gatherMiddleware())
                ->contains(fn ($m) => in_array($m, ['admin', 'staff'], true) || str_starts_with($m, 'role:')))
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unguarded);
    }

    /**
     * @return array<string, array{string, string, ?string}>
     */
    public static function guardedRoutes(): array
    {
        // [method, uri, the role that opens it (null: admins only)]
        return [
            'airport manager' => ['get', '/admin/airports', 'airport_manager'],
            'dispatcher' => ['get', '/admin/cargo-types', 'dispatcher'],
            'fleet admin' => ['get', '/admin/fleet', 'fleet_admin'],
            'tour admin' => ['get', '/admin/tours', 'tour_admin'],
            'fleet manager' => ['post', '/aircraft/maintenance/relocate', 'fleet_manager'],
            'staff' => ['get', '/admin/dashboard', 'dispatcher'],
            'admin' => ['get', '/admin/users', null],
        ];
    }

    #[DataProvider('guardedRoutes')]
    public function test_a_pilot_without_the_role_is_turned_away(string $method, string $uri, ?string $role): void
    {
        $this->actingAs(User::factory()->create())->{$method}($uri)
            ->assertRedirect()
            ->assertSessionHas('error', self::REFUSED);
    }

    #[DataProvider('guardedRoutes')]
    public function test_the_role_or_an_admin_gets_in(string $method, string $uri, ?string $role): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->{$method}($uri);
        $this->assertNotSame(self::REFUSED, session('error'));

        if ($role) {
            $holder = User::factory()->create();
            $holder->roles()->attach(Role::where('role', $role)->firstOrFail());
            $this->actingAs($holder)->{$method}($uri);
            $this->assertNotSame(self::REFUSED, session('error'));
        }
    }

    public function test_one_role_does_not_open_another_roles_pages(): void
    {
        $dispatcher = User::factory()->create();
        $dispatcher->roles()->attach(Role::where('role', 'dispatcher')->firstOrFail());

        $this->actingAs($dispatcher)->get('/admin/fleet')->assertSessionHas('error', self::REFUSED);
        $this->actingAs($dispatcher)->get('/admin/users')->assertSessionHas('error', self::REFUSED);
    }
}
