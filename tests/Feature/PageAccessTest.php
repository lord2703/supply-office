<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Page access tests.
class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_PAGES = [
        '/admin/dashboard', '/admin/inventory', '/admin/transactions', '/admin/reports',
        '/admin/settings', '/admin/profile',
        '/admin/procurement/purchase-requests', '/admin/procurement/activity-designs',
        '/admin/procurement/purchase-orders', '/admin/procurement/inspections',
        '/admin/procurement/requisitions',
    ];

    private const CCIS_PAGES = [
        '/ccis/dashboard', '/ccis/inventory', '/ccis/reports', '/ccis/profile',
        '/ccis/procurement/purchase-requests', '/ccis/procurement/purchase-orders',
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
}
