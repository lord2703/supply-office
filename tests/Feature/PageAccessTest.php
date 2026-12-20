<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Page access tests.
class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PAGES = [
        '/admin/dashboard', '/admin/inventory', '/admin/transactions', '/admin/reports',
        '/admin/users', '/admin/settings', '/admin/profile', '/admin/guide',
        '/admin/procurement/ppmp', '/admin/procurement/purchase-requests', '/admin/procurement/activity-designs',
        '/admin/procurement/purchase-orders', '/admin/procurement/inspections',
        '/admin/procurement/requisitions',
    ];

    private const CCIS_PAGES = [
        '/ccis/dashboard', '/ccis/inventory', '/ccis/reports', '/ccis/profile', '/ccis/guide',
        '/ccis/procurement', '/ccis/procurement/ppmp', '/ccis/procurement/purchase-requests', '/ccis/procurement/purchase-orders',
        '/ccis/procurement/inspections', '/ccis/procurement/requisitions',
    ];

    public function test_admin_can_open_every_admin_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        foreach (self::ADMIN_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_ccis_can_open_every_ccis_page(): void
    {
        $ccis = User::factory()->create(['role' => 'ccis', 'status' => 'active']);

        foreach (self::CCIS_PAGES as $url) {
            $this->actingAs($ccis)->get($url)->assertOk();
        }
    }

    public function test_each_role_is_kept_out_of_the_other_portal(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $ccis  = User::factory()->create(['role' => 'ccis', 'status' => 'active']);

        $this->actingAs($ccis)->get('/admin/procurement/purchase-orders')->assertForbidden();
        $this->actingAs($admin)->get('/ccis/procurement/inspections')->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/ccis/procurement/purchase-requests')->assertRedirect(route('login'));
    }

    public function test_profile_can_be_updated(): void
    {
        $ccis = User::factory()->create(['role' => 'ccis', 'status' => 'active']);

        $this->actingAs($ccis)
            ->put(route('ccis.profile.update'), ['name' => 'CCIS Secretary', 'email' => 'secretary@example.com'])
            ->assertSessionHas('success');

        $this->assertSame('CCIS Secretary', $ccis->fresh()->name);
    }

    public function test_profile_lists_only_the_users_own_sign_ins(): void
    {
        $ccis  = User::factory()->create();
        $other = User::factory()->admin()->create();
        $sign  = fn (User $user, string $ip, bool $ok) => LoginAttempt::create([
            'username' => $user->name, 'user_id' => $user->id, 'ip_address' => $ip, 'successful' => $ok,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/140.0 Safari/537.36',
        ]);
        $sign($ccis, '10.0.0.1', true);
        $sign($ccis, '10.0.0.2', false);
        $sign($other, '10.0.0.3', true);

        $this->actingAs($ccis)->get('/ccis/profile')->assertOk()
            ->assertSee('Chrome on Windows')->assertSee('10.0.0.1')
            ->assertSee('10.0.0.2')->assertSee('Failed')
            ->assertDontSee('10.0.0.3');
    }

    public function test_a_username_already_in_use_cannot_be_taken(): void
    {
        User::factory()->admin()->create(['name' => 'supply']);
        $ccis = User::factory()->create(['name' => 'staff1']);

        $this->actingAs($ccis)
            ->put(route('ccis.profile.update'), ['name' => 'supply', 'email' => $ccis->email])
            ->assertSessionHasErrors('name');

        $this->assertSame('staff1', $ccis->fresh()->name);
    }
}
