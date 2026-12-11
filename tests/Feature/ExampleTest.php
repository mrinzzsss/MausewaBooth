<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_visiting_home_are_redirected_to_public_catalog(): void
    {
        $response = $this->get(route('home'));

        $response->assertRedirect(route('catalog.index'));
    }

    public function test_tenant_visiting_home_is_redirected_to_catalog(): void
    {
        $tenant = User::factory()->create();

        $response = $this->actingAs($tenant)->get(route('home'));

        $response->assertRedirect(route('catalog.index'));
    }

    public function test_admin_visiting_home_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('home'));

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_starter_kit_dashboard_route_is_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertNotFound();
    }

    public function test_unused_fortify_features_are_disabled(): void
    {
        $this->assertFalse(Features::enabled(Features::emailVerification()));
        $this->assertFalse(Features::enabled(Features::twoFactorAuthentication()));
        $this->assertFalse(Features::enabled(Features::passkeys()));
        $this->assertTrue(Features::enabled(Features::registration()));
    }
}
