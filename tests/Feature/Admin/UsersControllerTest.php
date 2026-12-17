<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UsersControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;
    protected Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->regularUser = User::factory()->create(['is_admin' => false]);
        $this->role = Role::factory()->create(['role' => 'fleet_manager']);
    }

    // --- ShowUsersController ---

    public function test_admin_users_page_lists_everyone_with_staff_first(): void
    {
        $this->regularUser->roles()->attach($this->role);
        $plain = User::factory()->create(['name' => 'Jet Stream', 'email' => 'jet@example.com']);

        $this->actingAs($this->admin)->get('/admin/users')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->where('counts', ['all' => 3, 'staff' => 2, 'inactive' => 0])
                ->has('users.data', 3)
                ->where('users.data.0.id', $this->admin->id)
                ->where('users.data.0.isAdmin', true)
                ->where('users.data.1.roleIds', [$this->role->id])
                ->where('users.data.2.id', $plain->id)
                ->where('users.data.2.email', 'jet@example.com')
                ->where('users.data.2.isActive', true)
                ->where('roles', fn ($roles) => collect($roles)->contains('id', $this->role->id)));
    }

    public function test_admin_users_page_filters_and_searches(): void
    {
        $this->regularUser->roles()->attach($this->role);
        $inactive = User::factory()->create(['name' => 'Gone Fishing', 'is_active' => false]);

        $this->actingAs($this->admin)->get('/admin/users?view=staff')
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 2));
        $this->actingAs($this->admin)->get('/admin/users?view=inactive')
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $inactive->id));
        $this->actingAs($this->admin)->get('/admin/users?search=fishing')
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
        $this->actingAs($this->admin)->get('/admin/users?search='.$inactive->pilot_id)
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $inactive->id));
    }

    public function test_non_admin_cannot_access_users_page(): void
    {
        $response = $this->actingAs($this->regularUser)->get('/admin/users');

        $response->assertStatus(302);
    }

    // --- SetStatusController ---

    public function test_admin_can_mark_a_member_inactive_and_active_again(): void
    {
        $this->actingAs($this->admin)->post("/admin/users/{$this->regularUser->id}/active", ['active' => false])->assertRedirect();
        $this->assertFalse((bool) $this->regularUser->fresh()->is_active);

        // Saying which, rather than toggling, so a repeat changes nothing.
        $this->actingAs($this->admin)->post("/admin/users/{$this->regularUser->id}/active", ['active' => false])->assertRedirect();
        $this->assertFalse((bool) $this->regularUser->fresh()->is_active);

        $this->actingAs($this->admin)->post("/admin/users/{$this->regularUser->id}/active", ['active' => true])->assertRedirect();
        $this->assertTrue((bool) $this->regularUser->fresh()->is_active);
    }

    public function test_admin_cannot_change_their_own_status(): void
    {
        $this->actingAs($this->admin)
            ->post("/admin/users/{$this->admin->id}/active", ['active' => false])
            ->assertSessionHas('error', 'You cannot change your own status');
        $this->assertTrue((bool) $this->admin->fresh()->is_active);
    }

    public function test_status_of_an_unknown_member_is_not_found(): void
    {
        $this->actingAs($this->admin)->post('/admin/users/999999/active', ['active' => false])->assertNotFound();
    }

    public function test_status_cannot_be_changed_by_a_get_or_a_non_admin(): void
    {
        $this->actingAs($this->admin)->get("/admin/users/{$this->regularUser->id}/active")->assertStatus(405);
        $this->actingAs($this->regularUser)->post("/admin/users/{$this->admin->id}/active", ['active' => false])->assertRedirect();

        $this->assertTrue((bool) $this->admin->fresh()->is_active);
    }

    // --- UpdateUserPrivilegesController ---

    public function test_admin_can_grant_admin_flag(): void
    {
        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$this->regularUser->id}/privileges",
            ['is_admin' => true, 'roles' => []]
        );

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $this->regularUser->id, 'is_admin' => true]);
    }

    public function test_admin_can_revoke_admin_flag(): void
    {
        // Need three admins so demoting one still leaves two
        $privilegedUser = User::factory()->create(['is_admin' => true]);
        User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$privilegedUser->id}/privileges",
            ['is_admin' => false, 'roles' => []]
        );

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $privilegedUser->id, 'is_admin' => false]);
    }

    public function test_admin_can_assign_roles_to_user(): void
    {
        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$this->regularUser->id}/privileges",
            ['is_admin' => false, 'roles' => [$this->role->id]]
        );

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('role_user', [
            'user_id' => $this->regularUser->id,
            'role_id' => $this->role->id,
        ]);
    }

    public function test_admin_can_sync_roles_removing_old_ones(): void
    {
        $extraRole = Role::factory()->create(['role' => 'airport_manager']);
        $this->regularUser->roles()->attach([$this->role->id, $extraRole->id]);

        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$this->regularUser->id}/privileges",
            ['is_admin' => false, 'roles' => [$this->role->id]]
        );

        $response->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('role_user', ['user_id' => $this->regularUser->id, 'role_id' => $this->role->id]);
        $this->assertDatabaseMissing('role_user', ['user_id' => $this->regularUser->id, 'role_id' => $extraRole->id]);
    }

    public function test_admin_can_clear_all_roles(): void
    {
        $this->regularUser->roles()->attach($this->role->id);

        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$this->regularUser->id}/privileges",
            ['is_admin' => false, 'roles' => []]
        );

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('role_user', ['user_id' => $this->regularUser->id]);
    }

    public function test_non_admin_cannot_update_privileges(): void
    {
        $response = $this->actingAs($this->regularUser)->post(
            "/admin/users/{$this->admin->id}/privileges",
            ['is_admin' => false, 'roles' => []]
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'is_admin' => true]);
    }

    public function test_admin_cannot_remove_their_own_admin_access(): void
    {
        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$this->admin->id}/privileges",
            ['is_admin' => false, 'roles' => []]
        );

        $response->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'is_admin' => true]);
    }

    public function test_cannot_remove_admin_when_only_two_admins_remain(): void
    {
        // $this->admin is the only admin; create a second so we can act as it
        $secondAdmin = User::factory()->create(['is_admin' => true]);

        // secondAdmin tries to demote $this->admin — would leave only 1 admin (secondAdmin)
        $response = $this->actingAs($secondAdmin)->post(
            "/admin/users/{$this->admin->id}/privileges",
            ['is_admin' => false, 'roles' => []]
        );

        $response->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'is_admin' => true]);
    }

    public function test_can_remove_admin_when_another_admin_exists(): void
    {
        // Three admins total — demoting one still leaves two
        $secondAdmin = User::factory()->create(['is_admin' => true]);
        $thirdAdmin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$thirdAdmin->id}/privileges",
            ['is_admin' => false, 'roles' => []]
        );

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $thirdAdmin->id, 'is_admin' => false]);
    }

    public function test_update_privileges_validates_role_exists(): void
    {
        $response = $this->actingAs($this->admin)->post(
            "/admin/users/{$this->regularUser->id}/privileges",
            ['is_admin' => false, 'roles' => [99999]]
        );

        $response->assertSessionHasErrors(['roles.0']);
    }
}
