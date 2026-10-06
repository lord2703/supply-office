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

    public function test_sign_in_animation_shows_once_after_a_correct_sign_in(): void
    {
        User::factory()->create(['name' => 'staff1', 'role' => 'ccis', 'status' => 'active']);

        $this->post(route('login.post'), ['username' => 'staff1', 'password' => 'password'])
            ->assertSessionHas('signed_in', true);
        $this->get(route('ccis.dashboard'))->assertOk()
            ->assertSee('id="signinTransition"', false)->assertSee('staff1')->assertSee('CCIS Portal');

        // Only once: a reload or the next page doesn't show it again
        $this->get(route('ccis.dashboard'))->assertOk()->assertDontSee('id="signinTransition"', false);

        $this->post(route('logout'));
        User::factory()->admin()->create(['name' => 'boss']);
        $this->post(route('login.post'), ['username' => 'boss', 'password' => 'password']);
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('id="signinTransition"', false)->assertSee('Supply Office');
    }

    public function test_sign_in_animation_never_shows_for_wrong_or_blocked_sign_ins(): void
    {
        User::factory()->create(['name' => 'staff1', 'status' => 'active']);
        User::factory()->create(['name' => 'old', 'status' => 'inactive']);

        foreach ([['staff1', 'wrong-password'], ['nobody', 'password'], ['old', 'password']] as [$username, $password]) {
            $this->from(route('login'))->post(route('login.post'), ['username' => $username, 'password' => $password])
                ->assertRedirect(route('login'))->assertSessionMissing('signed_in');
            $this->get(route('login'))->assertDontSee('id="signinTransition"', false);
            $this->assertGuest();
        }
    }
}
