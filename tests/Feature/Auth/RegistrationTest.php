<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register_as_tenant(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHas('status', __('auth.registered'));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame(Role::Tenant, $user->role);
        $this->assertSame('081234567890', $user->phone);
    }

    public function test_registration_requires_phone_number(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'nophone@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->post(route('register.store'), [
            'name' => 'Another User',
            'email' => 'taken@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_public_registration_ignores_role_input_and_always_creates_tenant(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Sneaky Admin',
            'email' => 'sneaky@example.com',
            'phone' => '081234567899',
            'role' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHas('status', __('auth.registered'));

        $user = User::where('email', 'sneaky@example.com')->firstOrFail();
        $this->assertSame(Role::Tenant, $user->role);
    }
}
