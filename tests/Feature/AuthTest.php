<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Sign-in tests.
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Username');
    }

    public function test_each_role_lands_on_its_own_dashboard(): void
    {
        User::factory()->create(['name' => 'admin', 'role' => 'admin', 'status' => 'active']);
        User::factory()->create(['name' => 'ccis', 'role' => 'ccis', 'status' => 'active']);

        $this->post(route('login.post'), ['username' => 'admin', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'));

        $this->post(route('login.post'), ['username' => 'ccis', 'password' => 'password'])
            ->assertRedirect(route('ccis.dashboard'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['name' => 'ccis', 'role' => 'ccis', 'status' => 'active']);

        $this->from(route('login'))
            ->post(route('login.post'), ['username' => 'ccis', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        User::factory()->create(['name' => 'old', 'role' => 'ccis', 'status' => 'inactive']);

        $this->post(route('login.post'), ['username' => 'old', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create(['role' => 'ccis', 'status' => 'active']);

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
