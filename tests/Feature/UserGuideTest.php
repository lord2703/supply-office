<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\UserGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests for the user guide and the first-time tour.
class UserGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_reads_its_own_part_of_the_manual(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.guide'))->assertOk()
            ->assertSee('How a request moves')->assertSee('Handle Purchase Orders')->assertSee('I forgot my password')
            ->assertSee(route('admin.procurement.index', 'purchase-orders'), false)
            ->assertDontSee('Submit a Purchase Request')->assertDontSee('**')->assertDontSee('###');

        $this->actingAs(User::factory()->create())->get(route('ccis.guide'))->assertOk()
            ->assertSee('Submit a Purchase Request')->assertSee('The <strong>Procurement</strong> page has five tabs', false)
            ->assertDontSee('Handle Purchase Orders');
    }

    public function test_every_page_link_belongs_to_a_topic_of_the_manual(): void
    {
        foreach (UserGuide::PAGES as $role => $pages) {
            $topics = collect(UserGuide::for($role))->flatMap(fn($part) => $part['topics']);

            $this->assertSame([], array_values(array_diff(array_keys($pages), $topics->pluck('title')->all())), "$role topics were renamed in the manual");
            $this->assertSame($topics->count(), $topics->pluck('id')->unique()->count(), "$role topics share a name");
        }
    }

    public function test_the_tour_opens_once_and_can_be_started_again(): void
    {
        foreach (['admin' => User::factory()->admin()->create(), 'ccis' => User::factory()->create()] as $role => $user) {
            $dashboard = "$role.dashboard";
            $this->actingAs($user)->get(route($dashboard))->assertOk()->assertSee('js/tour.js', false);

            $this->post(route('tour.done'))->assertNoContent();
            $this->assertNotNull($user->fresh()->tour_seen_at);

            $this->actingAs($user->fresh())->get(route($dashboard))->assertOk()->assertDontSee('js/tour.js', false);
            $this->get(route($dashboard, ['tour' => 1]))->assertOk()->assertSee('js/tour.js', false);
        }
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_guests_cannot_open_the_guide(): void
    {
        $this->get(route('admin.guide'))->assertRedirect(route('login'));
        $this->post(route('tour.done'))->assertRedirect(route('login'));
    }

    public function test_the_manual_is_included_on_docker_hosts(): void
    {
        $ignored = array_map('trim', file(base_path('.dockerignore')));

        $this->assertNotContains('docs', $ignored);
        $this->assertContains('!docs/USER_MANUAL.md', $ignored);
    }
}
