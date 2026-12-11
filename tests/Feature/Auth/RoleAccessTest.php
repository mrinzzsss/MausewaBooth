<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_is_accessible_without_login(): void
    {
        $this->get(route('catalog.index'))->assertOk();
    }

    public function test_guests_are_redirected_to_login_when_visiting_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_tenant_receives_403_when_accessing_admin_dashboard(): void
    {
        $tenant = User::factory()->create();

        $this->actingAs($tenant)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_seeder_creates_admin_and_two_tenants_and_admin_can_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@mausewabooth.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(2, User::where('role', Role::Tenant)->count());

        $response = $this->post(route('login.store'), [
            'email' => 'admin@mausewabooth.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }
}
