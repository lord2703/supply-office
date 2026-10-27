<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Iar;
use App\Models\ItemRequest;
use App\Models\PurchaseOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Stock ledger tests: every stock change is recorded and shows on the stock card.
class StockLedgerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    // Creates the admin.
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    // Adds an item through the inventory form.
    private function addItem(int $qty = 20): InventoryItem
    {
        $this->actingAs($this->admin)->post(route('admin.inventory.store'), [
            'name' => 'Bond Paper A4', 'category' => 'Paper', 'unit' => 'ream', 'quantity' => $qty, 'reorder_level' => 5,
        ])->assertSessionHas('success');

        return InventoryItem::latest('id')->first();
    }

    // Sends the edit form for an item.
    private function edit(InventoryItem $item, array $changes)
    {
        return $this->actingAs($this->admin)->from(route('admin.inventory.index'))
            ->put(route('admin.inventory.update', $item), $changes + [
                'name' => $item->name, 'category' => $item->category, 'unit' => $item->unit,
                'quantity' => $item->quantity, 'reorder_level' => $item->reorder_level, 'unit_price' => $item->unit_price,
            ]);
    }

    public function test_a_new_item_records_its_beginning_balance(): void
    {
        $item = $this->addItem(20);
        $row = Transaction::sole();
        $this->assertSame(['stock_in', 'initial', 20], [$row->type, $row->source, $row->quantity]);
        $this->assertSame($item->id, $row->inventory_item_id);

        $this->addItem(0);
        $this->assertSame(1, Transaction::count(), 'an item added with 0 records nothing');
    }

    public function test_changing_a_quantity_needs_a_reason_and_is_recorded(): void
    {
        $item = $this->addItem(20);

        $this->edit($item, ['quantity' => 15])->assertSessionHasErrors('adjustment_reason');
        $this->assertSame(20, $item->fresh()->quantity);

        $this->edit($item, ['quantity' => 15, 'adjustment_reason' => 'Other'])->assertSessionHasErrors('adjustment_note');

        $this->edit($item, ['quantity' => 15, 'adjustment_reason' => 'Damaged', 'adjustment_note' => 'Water leak'])
            ->assertSessionHas('success');
        $this->assertSame(15, $item->fresh()->quantity);
        $row = Transaction::latest('id')->first();
        $this->assertSame(['stock_out', 'adjustment', 5, 'Damaged: Water leak'], [$row->type, $row->source, $row->quantity, $row->remarks]);

        // The activity log keeps the before and after values
        $this->assertStringContainsString('quantity: 20 → 15 (Damaged)', ActivityLog::latest('id')->value('description'));

        // A count that finds more stock is a stock-in
        $this->edit($item->fresh(), ['quantity' => 18, 'adjustment_reason' => 'Physical count correction'])->assertSessionHas('success');
        $this->assertSame(['stock_in', 3], [Transaction::latest('id')->value('type'), Transaction::latest('id')->value('quantity')]);
    }

    public function test_editing_other_fields_needs_no_reason(): void
    {
        $item = $this->addItem(20);
        $this->edit($item, ['unit_price' => 250, 'reorder_level' => 8])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(1, Transaction::count());
        $this->assertStringContainsString('unit price: ₱0.00 → ₱250.00', ActivityLog::latest('id')->value('description'));
    }

    public function test_a_rejected_edit_keeps_the_form_in_edit_mode(): void
    {
        $item = $this->addItem(20);
        $this->edit($item, ['quantity' => 15, 'editing_id' => $item->id, '_method' => 'PUT'])->assertSessionHasErrors('adjustment_reason');

        $this->get(route('admin.inventory.index'))->assertOk()
            ->assertSee('Edit Item')->assertSee(route('admin.inventory.update', $item), false)
            ->assertSee('Reason for the quantity change');
    }

    public function test_an_accepted_delivery_records_a_stock_in(): void
    {
        $ccis = User::factory()->create();
        $item = InventoryItem::create(['name' => 'Bond Paper A4', 'category' => 'Paper', 'unit' => 'ream', 'quantity' => 10, 'reorder_level' => 5]);
        $pr = ItemRequest::create([
            'requester_id' => $ccis->id, 'department_id' => Department::ccisId(), 'inventory_item_id' => $item->id,
            'item_description' => 'Bond Paper A4', 'category' => 'Paper', 'unit' => 'ream', 'quantity_requested' => 5,
            'purpose' => 'Exams', 'status' => 'approved',
        ]);
        $po = PurchaseOrder::create([
            'item_request_id' => $pr->id, 'item_description' => 'Bond Paper A4', 'category' => 'Paper', 'unit' => 'ream',
            'quantity' => 5, 'unit_cost' => 250, 'total_cost' => 1250, 'status' => 'delivered', 'created_by' => $ccis->id,
        ]);
        $iar = Iar::create(['purchase_order_id' => $po->id, 'item_description' => 'Bond Paper A4', 'quantity_delivered' => 5, 'status' => 'for_inspection', 'created_by' => $ccis->id]);

        $this->actingAs($ccis)->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 5])->assertSessionHas('success');

        $this->assertSame(15, $item->fresh()->quantity);
        $row = Transaction::sole();
        $this->assertSame(['stock_in', 'iar', 5, $iar->iar_no], [$row->type, $row->source, $row->quantity, $row->reference]);
    }

    public function test_stock_card_shows_every_movement_with_a_running_balance(): void
    {
        $item = $this->addItem(20);
        $this->edit($item, ['quantity' => 15, 'adjustment_reason' => 'Damaged'])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'inventory_item_id' => $item->id, 'quantity' => 4, 'recipient' => 'CCIS Office',
        ])->assertSessionHas('success');

        $html = $this->get(route('admin.inventory.stock-card', $item))->assertOk()
            ->assertSee('Stock Card')->assertSee('Beginning balance')->assertSee('Adjustment')->assertSee('to CCIS Office')
            ->getContent();
        $this->assertSame([20, 15, 11], $this->balances($html));
        $this->assertSame(11, $item->fresh()->quantity);

        $this->actingAs(User::factory()->create())->get(route('admin.inventory.stock-card', $item))->assertForbidden();
    }

    public function test_totals_and_reports_count_only_items_issued(): void
    {
        $item = $this->addItem(20);
        $this->edit($item, ['quantity' => 17, 'adjustment_reason' => 'Lost or missing'])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'inventory_item_id' => $item->id, 'quantity' => 4, 'recipient' => 'CCIS Office',
        ])->assertSessionHas('success');

        $this->assertSame(4, (int) Transaction::issued()->sum('quantity'));
        $this->getJson(route('admin.transactions.live'))->assertOk()->assertJsonPath('total_issued', 4);
        $this->get(route('admin.transactions.index'))->assertOk()->assertSee('Stock In')->assertSee('Stock Out');
    }

    public function test_each_movement_links_to_its_document(): void
    {
        $item = $this->addItem(20);
        $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'inventory_item_id' => $item->id, 'quantity' => 2, 'recipient' => 'CCIS Office',
        ])->assertSessionHas('success');
        Transaction::create(['inventory_item_id' => $item->id, 'quantity' => 3, 'type' => 'stock_out', 'source' => 'ris', 'reference' => 'RIS-0007', 'recipient' => 'ccis']);
        Transaction::create(['inventory_item_id' => $item->id, 'quantity' => 4, 'type' => 'stock_in', 'source' => 'iar', 'reference' => 'IAR-0012']);

        $this->get(route('admin.transactions.index'))->assertOk()
            ->assertSee(route('admin.ris.print', 7), false)->assertSee('Open RIS')
            ->assertSee(route('admin.iar.print', 12), false)->assertSee('Open IAR')
            ->assertSee(route('admin.inventory.stock-card', $item), false)->assertSee('Stock card');

        // Only the manual stock-out has a delete button
        $html = $this->get(route('admin.transactions.index'))->getContent();
        $this->assertSame(1, substr_count($html, 'class="btn-delete"'));
    }

    public function test_only_manual_stock_outs_can_be_deleted(): void
    {
        $item = $this->addItem(20);
        $beginning = Transaction::sole();
        $this->actingAs($this->admin)->delete(route('admin.transactions.destroy', $beginning))->assertSessionHas('error');
        $this->assertNotNull($beginning->fresh());

        // An item with only its beginning balance can still be deleted (it was just added by mistake)
        $this->actingAs($this->admin)->delete(route('admin.inventory.destroy', $item))->assertSessionHas('success');
        $this->assertNull($item->fresh());
        $this->assertSame(0, Transaction::count());
    }

    // Reads the Balance column of the stock card.
    private function balances(string $html): array
    {
        preg_match_all('#<td class="num"><strong>(\d+)</strong></td>#', $html, $m);

        return array_map('intval', $m[1]);
    }
}
