<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests for the activity log, notifications, error pages, privacy notice and time zone.
class ChecklistFeaturesTest extends TestCase
{
    use RefreshDatabase;

    // Creates a pending Purchase Request.
    private function pendingPr(User $ccis): ItemRequest
    {
        return ItemRequest::create([
            'requester_id' => $ccis->id, 'department_id' => Department::ccisId(), 'item_description' => 'Bond paper',
            'category' => 'Stationery', 'unit' => 'reams', 'quantity_requested' => 2, 'purpose' => 'x', 'status' => 'pending',
        ]);
    }

    public function test_actions_are_recorded_in_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'supply-admin']);
        $pr = $this->pendingPr(User::factory()->create());

        $this->actingAs($admin)->post(route('admin.ccis-requests.approve', $pr), ['unit_cost' => 5]);
        $log = ActivityLog::latest('id')->first();
        $this->assertSame('admin.ccis-requests.approve', $log->action);
        $this->assertSame('success', $log->status);
        $this->assertSame($pr->pr_no, $log->subject);
        $this->assertSame('supply-admin', $log->user_name);
        $this->assertStringContainsString('approved', $log->description);
        $this->assertSame('Approved purchase request', $log->action_label);

        $this->actingAs($admin)->post(route('admin.ccis-requests.approve', $pr), ['unit_cost' => 5]);
        $this->assertSame('refused', ActivityLog::latest('id')->first()->status);

        $count = ActivityLog::count();
        $fresh = $this->pendingPr(User::factory()->create());
        $this->actingAs($admin)->post(route('admin.ccis-requests.approve', $fresh), [])->assertSessionHasErrors('unit_cost');
        $this->actingAs($admin)->get(route('admin.dashboard'));
        $this->assertSame($count, ActivityLog::count());
    }

    public function test_sign_in_and_sign_out_are_recorded(): void
    {
        User::factory()->create(['name' => 'ccis']);
        $this->post(route('login.post'), ['username' => 'ccis', 'password' => 'password']);
        $this->post(route('logout'));

        $this->assertSame(['login', 'logout'], ActivityLog::orderBy('id')->pluck('action')->all());
    }

    public function test_only_admins_can_view_and_export_the_log(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::record('admin.po.approve', 'PO-0001 approved.', 'PO-0001', 'success', $admin);

        $this->actingAs($admin)->get(route('admin.activity-log.index'))
            ->assertOk()->assertSee('PO-0001 approved.')->assertSee('Approved purchase order');
        $this->actingAs($admin)->get(route('admin.activity-log.index', ['q' => 'approved purchase']))
            ->assertOk()->assertSee('PO-0001 approved.');
        $this->actingAs($admin)->get(route('admin.activity-log.index', ['q' => 'nothing-matches']))
            ->assertOk()->assertDontSee('PO-0001 approved.');
        $csv = $this->actingAs($admin)->get(route('admin.activity-log.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('PO-0001', $csv);

        $this->actingAs(User::factory()->create())->get(route('admin.activity-log.index'))->assertForbidden();
    }

    public function test_admin_sees_what_ccis_wrote_on_requests_and_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $ccis = User::factory()->create(['name' => 'staff1']);
        $pr = $this->pendingPr($ccis);
        $pr->update(['purpose' => 'For the midterm exam printing', 'remarks' => 'Urgent, exams start Monday']);

        // Purchase Request tab: in the table and in the approve window's data
        $this->actingAs($admin)->get('/admin/procurement/purchase-requests')->assertOk()
            ->assertSee('Justification:')->assertSee('For the midterm exam printing')
            ->assertSee('Remarks:')->assertSee('Urgent, exams start Monday')
            ->assertSee('data-purpose="For the midterm exam printing"', false);

        // Purchase Order tab: delivery terms and remarks
        \App\Models\PurchaseOrder::create([
            'item_request_id' => $pr->id, 'item_description' => 'Bond paper', 'category' => 'Stationery', 'unit' => 'reams',
            'quantity' => 2, 'status' => 'pending', 'created_by' => $ccis->id,
            'delivery_terms' => 'Within 7 days', 'remarks' => 'Deliver to the CCIS office',
        ]);
        $this->actingAs($admin)->get('/admin/procurement/purchase-orders')->assertOk()
            ->assertSee('Delivery terms:')->assertSee('Within 7 days')->assertSee('Deliver to the CCIS office')
            ->assertSee('data-remarks="Deliver to the CCIS office"', false)->assertSee('id="poApproveNote"', false)->assertSee('id="poRejectNote"', false);
    }

    public function test_notification_history_page(): void
    {
        $ccis = User::factory()->create();
        foreach (range(1, 12) as $i) {
            Notification::notifyUser($ccis->id, 'pr_approved', "Update $i", "Message $i", '/ccis/procurement/purchase-orders');
        }
        $other = User::factory()->create();
        Notification::notifyUser($other->id, 'pr_approved', 'Not yours', 'secret');

        $this->actingAs($ccis)->get(route('notifications.index'))
            ->assertOk()->assertSee('Update 12')->assertSee('Mark all read (12)')->assertDontSee('Not yours');

        $n = Notification::where('user_id', $ccis->id)->first();
        $this->actingAs($ccis)->get(route('notifications.open', $n))->assertRedirect('/ccis/procurement/purchase-orders');
        $this->assertTrue($n->fresh()->is_read);

        $this->actingAs($ccis)->get(route('notifications.open', Notification::where('user_id', $other->id)->first()))->assertNotFound();

        $this->actingAs($ccis)->post(route('notifications.markAllRead'))->assertSessionHas('success');
        $this->assertSame(0, Notification::where('user_id', $ccis->id)->where('is_read', false)->count());
        $this->actingAs($ccis)->postJson(route('notifications.markAllRead'))->assertOk()->assertJson(['success' => true]);

        $this->actingAs(User::factory()->admin()->create())->get(route('notifications.index'))->assertOk();
    }

    public function test_external_notification_links_are_not_followed(): void
    {
        $ccis = User::factory()->create();
        Notification::notifyUser($ccis->id, 'pr_approved', 'x', 'y', 'https://evil.example/');
        $n = Notification::first();

        $this->actingAs($ccis)->get(route('notifications.open', $n))->assertRedirect(route('notifications.index'));
    }

    public function test_friendly_error_pages(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found')->assertSee('Go to the home page');
        $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden()->assertSee('Access denied');
    }

    public function test_privacy_notice_is_public_and_linked_from_login(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Data Privacy Act of 2012')->assertSee('Your rights');
        $this->get(route('login'))->assertOk()->assertSee(route('privacy'), false);
    }

    public function test_app_runs_on_manila_time(): void
    {
        $this->assertSame('Asia/Manila', config('app.timezone'));
        $this->assertSame('+08:00', now()->format('P'));
    }
}
