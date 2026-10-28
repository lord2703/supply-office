<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Department;
use App\Models\DepartmentInventory;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\Ris;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests for double submits and other safeguards.
class SafeguardsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ccis;

    // Creates the users.
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->ccis  = User::factory()->create();
    }

    // Creates an inventory item.
    private function item(int $qty = 50): InventoryItem
    {
        return InventoryItem::create([
            'name' => 'Item ' . uniqid(), 'category' => 'Stationery', 'unit' => 'pcs',
            'quantity' => $qty, 'reorder_level' => 5, 'created_by' => $this->admin->id,
        ]);
    }

    public function test_manual_transaction_delete_restores_stock(): void
    {
        $item = $this->item(50);
        $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'inventory_item_id' => $item->id, 'quantity' => 5, 'recipient' => 'Lab',
        ])->assertSessionHas('success');
        $this->assertSame(45, $item->fresh()->quantity);

        $txn = Transaction::first();
        $this->actingAs($this->admin)->delete(route('admin.transactions.destroy', $txn))->assertSessionHas('success');

        $this->assertNull(Transaction::find($txn->id), 'the transaction is really deleted');
        $this->assertSame(50, $item->fresh()->quantity, 'and its stock restored');
    }

    public function test_transaction_from_an_issued_ris_cannot_be_deleted(): void
    {
        $item = $this->item(50);
        $txn = Transaction::create([
            'inventory_item_id' => $item->id, 'department_id' => Department::ccisId(), 'processed_by' => $this->admin->id,
            'quantity' => 5, 'recipient' => 'ccis', 'remarks' => 'RIS-0012 issued for PR-0027', 'type' => 'stock_out', 'source' => 'ris',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.transactions.destroy', $txn))->assertSessionHas('error');
        $this->assertNotNull(Transaction::find($txn->id));
    }

    public function test_stock_out_cannot_exceed_stock(): void
    {
        $item = $this->item(3);
        $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'inventory_item_id' => $item->id, 'quantity' => 4, 'recipient' => 'Lab',
        ])->assertSessionHasErrors('quantity');
        $this->assertSame(3, $item->fresh()->quantity);
    }

    public function test_inventory_item_with_history_is_kept(): void
    {
        $used = $this->item();
        Transaction::create([
            'inventory_item_id' => $used->id, 'department_id' => Department::ccisId(), 'processed_by' => $this->admin->id,
            'quantity' => 1, 'recipient' => 'Lab', 'type' => 'stock_out',
        ]);
        $this->actingAs($this->admin)->delete(route('admin.inventory.destroy', $used))->assertSessionHas('error');
        $this->assertNotNull(InventoryItem::find($used->id));
        $this->assertSame(1, Transaction::where('inventory_item_id', $used->id)->count(), 'history not cascaded away');

        $unused = $this->item();
        $this->actingAs($this->admin)->delete(route('admin.inventory.destroy', $unused))->assertSessionHas('success');
        $this->assertNull(InventoryItem::find($unused->id));
    }

    public function test_user_with_records_is_kept_and_others_can_be_deleted(): void
    {
        ItemRequest::create([
            'requester_id' => $this->ccis->id, 'department_id' => Department::ccisId(), 'item_description' => 'Paper',
            'category' => 'Stationery', 'unit' => 'reams', 'quantity_requested' => 1, 'purpose' => 'x', 'status' => 'pending',
        ]);
        $this->actingAs($this->admin)->delete(route('admin.settings.users.destroy', $this->ccis))->assertSessionHasErrors('error');
        $this->assertNotNull(User::find($this->ccis->id));
        $this->assertSame(1, ItemRequest::where('requester_id', $this->ccis->id)->count());

        $spare = User::factory()->create();
        $this->actingAs($this->admin)->delete(route('admin.settings.users.destroy', $spare))->assertSessionHas('success');
        $this->assertNull(User::find($spare->id));
    }

    public function test_bell_counts_all_unread_notifications(): void
    {
        foreach (range(1, 14) as $i) {
            Notification::notifyUser($this->ccis->id, 'pr_submitted', "N$i", 'msg');
        }

        $this->actingAs($this->ccis)->getJson(route('notifications.fetch'))
            ->assertOk()->assertJsonPath('unread', 14)->assertJsonCount(10, 'notifications');
    }

    public function test_deactivated_user_is_logged_out_with_a_message(): void
    {
        $this->ccis->update(['status' => 'inactive']);

        $this->actingAs($this->ccis)->get('/ccis/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_settings_are_saved_and_applied(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'system_name' => 'CCIS Supply Desk', 'institution' => 'UA – Main', 'low_stock_threshold' => 7, 'per_page' => 10,
        ])->assertSessionHas('success');

        $this->assertSame(10, Setting::perPage());

        foreach (range(1, 12) as $i) $this->item();
        $page = $this->actingAs($this->admin)->get(route('admin.inventory.index'))->assertOk();
        $page->assertSee('CCIS Supply Desk');
        $page->assertSee('name="reorder_level"', false);
        $page->assertSee('value="7"', false);
        $this->assertSame(10, $page->viewData('items')->perPage());
    }

    public function test_stale_po_actions_cannot_override_a_newer_status(): void
    {
        $po = PurchaseOrder::create([
            'item_description' => 'Paper', 'category' => 'Stationery', 'unit' => 'reams', 'quantity' => 2,
            'unit_cost' => 1, 'total_cost' => 2, 'status' => 'processing', 'created_by' => $this->ccis->id,
        ]);

        $this->actingAs($this->admin)->post(route('admin.po.deliver', $po), ['signatory' => 'X'])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.po.cancel', $po))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.po.deliver', $po), ['signatory' => 'X'])->assertSessionHas('error');

        $this->assertSame('delivered', $po->fresh()->status);
        $this->assertSame(1, Iar::where('purchase_order_id', $po->id)->count());
    }

    public function test_receipt_and_issue_apply_only_once(): void
    {
        $item = $this->item(10);
        $ris = Ris::create([
            'inventory_item_id' => $item->id, 'department_id' => Department::ccisId(), 'requested_by' => $this->ccis->id,
            'quantity_requested' => 4, 'purpose' => 'x', 'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->post(route('admin.ris.issue', $ris), ['quantity_issued' => 4])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.ris.issue', $ris), ['quantity_issued' => 4])->assertSessionHas('error');
        $this->assertSame(6, $item->fresh()->quantity, 'stock deducted once');

        $this->actingAs($this->ccis)->post(route('ccis.procurement.ris.confirm-received', $ris))->assertSessionHas('success');
        $this->actingAs($this->ccis)->post(route('ccis.procurement.ris.confirm-received', $ris))->assertSessionHas('error');
        $this->assertSame(4, (int) DepartmentInventory::where('inventory_item_id', $item->id)->value('quantity'), 'credited once');

        $this->actingAs($this->admin)->post(route('admin.ris.deny', $ris))->assertSessionHas('error');
        $this->assertSame('issued', $ris->fresh()->status);
    }

    public function test_activity_design_tab_lists_pending_first(): void
    {
        $dept = Department::ccisId();
        foreach (['approved', 'pending', 'rejected'] as $status) {
            Activity::create(['department_id' => $dept, 'created_by' => $this->ccis->id, 'name' => "AD $status", 'status' => $status]);
        }

        $activities = $this->actingAs($this->admin)->get('/admin/procurement/activity-designs')
            ->assertOk()->viewData('activities');

        $this->assertSame('pending', $activities->first()->status);
    }

    public function test_report_filters_reject_bad_dates(): void
    {
        $this->actingAs($this->admin)->from(route('admin.reports.index'))
            ->get(route('admin.reports.index', ['date_from' => 'banana']))
            ->assertSessionHasErrors('date_from');

        $this->actingAs($this->admin)->get(route('admin.reports.export', ['type' => 'iur']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.reports.export'))->assertOk();
    }

    public function test_scripts_and_styles_carry_a_version_so_browsers_load_updates(): void
    {
        $version = filemtime(public_path('js/live-forms.js'));
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('js/live-forms.js?v=' . $version, false)
            ->assertSee('css/admin/dashboard.css?v=', false);
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('css/login.css?v=', false);
    }

    public function test_app_pages_offer_the_dark_mode_switch_but_print_forms_stay_light(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('js/theme.js?v=', false)
            ->assertSee('data-theme-toggle', false);
        $this->get(route('admin.transactions.print'))->assertOk()->assertDontSee('js/theme.js', false);
        auth()->logout();

        $this->actingAs($this->ccis)->get(route('ccis.dashboard'))->assertOk()
            ->assertSee('js/theme.js?v=', false)
            ->assertSee('data-theme-toggle', false);
    }

    public function test_background_checks_do_not_use_up_the_result_message(): void
    {
        $item = ['name' => 'Bond Paper A4', 'category' => 'Paper', 'unit' => 'ream', 'quantity' => 20, 'reorder_level' => 10];

        // A notification check and a live-data check arrive between saving and showing the page
        $this->actingAs($this->admin)->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.store'), $item)->assertSessionHas('success');
        $this->getJson(route('notifications.fetch'))->assertOk();
        $this->getJson(route('admin.inventory.live'))->assertOk();
        $this->withHeader('X-Live-Refresh', '1')->get(route('admin.inventory.index'))->assertOk();
        $this->withoutHeader('X-Live-Refresh')->get(route('admin.inventory.index'))->assertOk()->assertSee('Item added successfully.');

        // The page shows it once only
        $this->get(route('admin.inventory.index'))->assertOk()->assertDontSee('Item added successfully.');

        // Validation errors survive a background check too
        $this->from(route('admin.inventory.index'))->post(route('admin.inventory.store'), ['name' => ''] + $item);
        $this->getJson(route('notifications.fetch'))->assertOk();
        $this->get(route('admin.inventory.index'))->assertOk()->assertSee('alert-error-msg', false);
    }
}
