<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DepartmentInventory;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PR → PO → Supply Office delivers → CCIS inspects (IAR) → RIS → CCIS
 * confirms receipt, including a rejected delivery that is redelivered.
 */
class ProcurementFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ccis;
    private Department $dept;
    private InventoryItem $paper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->ccis  = User::factory()->create(['role' => 'ccis', 'status' => 'active']);
        // Users have no department column — CCIS actions fall back to the
        // department named "CCIS" (Ccis\ProcurementController::departmentId).
        $this->dept  = Department::firstOrCreate(['name' => 'CCIS']);

        $this->paper = InventoryItem::create([
            'name' => 'A4 Bond Paper', 'category' => 'Stationery', 'unit' => 'reams',
            'quantity' => 50, 'reorder_level' => 10, 'created_by' => $this->admin->id,
        ]);
    }

    private function pendingPr(int $qty = 20): ItemRequest
    {
        return ItemRequest::create([
            'requester_id' => $this->ccis->id, 'department_id' => $this->dept->id,
            'inventory_item_id' => $this->paper->id, 'item_description' => $this->paper->name,
            'category' => $this->paper->category, 'unit' => $this->paper->unit,
            'quantity_requested' => $qty, 'purpose' => 'Office use', 'status' => 'pending',
        ]);
    }

    private function stage(ItemRequest $pr): array
    {
        $p = $pr->fresh()->load('purchaseOrders.iar.requisitions')->procurementProgress();

        return [$p['stage'] ?? null, $p['actor'] ?? null];
    }

    public function test_full_chain_with_a_rejected_and_redelivered_delivery(): void
    {
        $pr = $this->pendingPr();
        $this->assertSame(['pr_review', 'admin'], $this->stage($pr));

        // 1. Supply Office approves the PR
        $this->actingAs($this->admin)
            ->post(route('admin.ccis-requests.approve', $pr), ['unit_cost' => 2])
            ->assertSessionHas('success');
        $this->assertSame(['raise_po', 'ccis'], $this->stage($pr));

        // 2. CCIS raises the PO from it
        $this->actingAs($this->ccis)
            ->post(route('ccis.procurement.po.store'), ['item_request_id' => $pr->id])
            ->assertSessionHas('success');
        $po = $pr->fresh()->purchaseOrders()->first();
        $this->assertSame(20, (int) $po->quantity);
        $this->assertSame(['po_review', 'admin'], $this->stage($pr));

        // 3. Supply Office approves, processes and delivers it
        $this->actingAs($this->admin)->post(route('admin.po.approve', $po), ['unit_cost' => 2])->assertSessionHas('success');
        $this->assertSame(40.0, (float) $po->fresh()->total_cost);
        $this->actingAs($this->admin)->post(route('admin.po.process', $po))->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.po.deliver', $po), ['signatory' => 'CCIS Secretary'])->assertSessionHas('success');

        $iar = $po->fresh()->iar;
        $this->assertNotNull($iar, 'delivering creates the IAR');
        $this->assertSame('for_inspection', $iar->status);
        $this->assertSame(['inspection', 'ccis'], $this->stage($pr));

        // 4. CCIS rejects it with a reason — nothing enters stock
        $this->actingAs($this->ccis)
            ->post(route('ccis.procurement.iar.reject', $iar), ['rejection_reason' => 'Wrong size'])
            ->assertSessionHas('success');
        $this->assertSame('rejected', $iar->fresh()->status);
        $this->assertSame(50, $this->paper->fresh()->quantity);
        $this->assertSame(['redelivery', 'admin'], $this->stage($pr));
        $this->assertTrue(Notification::where('user_id', $this->admin->id)->where('message', 'like', '%Wrong size%')->exists());

        // 5. Supply Office redelivers → back to CCIS
        $this->actingAs($this->admin)->post(route('admin.iar.redeliver', $iar))->assertSessionHas('success');
        $this->assertSame('for_inspection', $iar->fresh()->status);
        $this->assertSame(1, (int) $iar->fresh()->redelivery_count);
        $this->assertSame(['inspection', 'ccis'], $this->stage($pr));

        // 6. CCIS accepts → Supply Office stock goes up
        $this->actingAs($this->ccis)
            ->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 20])
            ->assertSessionHas('success');
        $this->assertSame('accepted', $iar->fresh()->status);
        $this->assertSame(70, $this->paper->fresh()->quantity);
        $this->assertSame(['request_ris', 'ccis'], $this->stage($pr));

        // 7. CCIS requests the issue, Supply Office issues it
        $this->actingAs($this->ccis)->post(route('ccis.procurement.iar.request-ris', $iar))->assertSessionHas('success');
        $ris = $iar->fresh()->requisitions()->first();
        $this->assertSame(['ris_review', 'admin'], $this->stage($pr));

        $this->actingAs($this->admin)->post(route('admin.ris.issue', $ris), ['quantity_issued' => 20])->assertSessionHas('success');
        $this->assertSame(50, $this->paper->fresh()->quantity);
        $this->assertSame(['confirm_receipt', 'ccis'], $this->stage($pr));

        // 8. CCIS confirms receipt → My Inventory, PR complete
        $this->actingAs($this->ccis)->post(route('ccis.procurement.ris.confirm-received', $ris))->assertSessionHas('success');
        $this->assertSame(['received', ''], $this->stage($pr));
        $this->assertSame(20, (int) DepartmentInventory::where('department_id', $this->dept->id)
            ->where('inventory_item_id', $this->paper->id)->value('quantity'));
    }

    public function test_actions_cannot_be_repeated_or_skipped(): void
    {
        $pr = $this->pendingPr();

        // No PO before the PR is approved
        $this->actingAs($this->ccis)
            ->post(route('ccis.procurement.po.store'), ['item_request_id' => $pr->id])
            ->assertSessionHasErrors('item_request_id');

        $this->actingAs($this->admin)->post(route('admin.ccis-requests.approve', $pr), ['unit_cost' => 2]);
        $this->actingAs($this->ccis)->post(route('ccis.procurement.po.store'), ['item_request_id' => $pr->id]);
        $po = $pr->fresh()->purchaseOrders()->first();

        // Only one PO per PR
        $this->actingAs($this->ccis)
            ->post(route('ccis.procurement.po.store'), ['item_request_id' => $pr->id])
            ->assertSessionHasErrors('item_request_id');

        // Can't deliver before processing
        $this->actingAs($this->admin)->post(route('admin.po.approve', $po), ['unit_cost' => 2]);
        $this->actingAs($this->admin)->post(route('admin.po.deliver', $po), ['signatory' => 'X'])->assertSessionHas('error');

        $this->actingAs($this->admin)->post(route('admin.po.process', $po));
        $this->actingAs($this->admin)->post(route('admin.po.deliver', $po), ['signatory' => 'X']);
        $iar = $po->fresh()->iar;

        // Accepting more than delivered fails; accepting twice only adds stock once
        $this->actingAs($this->ccis)->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 21])
            ->assertSessionHasErrors('quantity_accepted');
        $this->actingAs($this->ccis)->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 20]);
        $this->actingAs($this->ccis)->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 20])
            ->assertSessionHas('error');
        $this->assertSame(70, $this->paper->fresh()->quantity);

        // Only a rejected delivery can be redelivered
        $this->actingAs($this->admin)->post(route('admin.iar.redeliver', $iar))->assertSessionHas('error');
    }

    public function test_only_the_owner_can_inspect_and_admin_cannot_accept(): void
    {
        $pr = $this->pendingPr();
        $this->actingAs($this->admin)->post(route('admin.ccis-requests.approve', $pr), ['unit_cost' => 2]);
        $this->actingAs($this->ccis)->post(route('ccis.procurement.po.store'), ['item_request_id' => $pr->id]);
        $po = $pr->fresh()->purchaseOrders()->first();
        $this->actingAs($this->admin)->post(route('admin.po.approve', $po), ['unit_cost' => 2]);
        $this->actingAs($this->admin)->post(route('admin.po.process', $po));
        $this->actingAs($this->admin)->post(route('admin.po.deliver', $po), ['signatory' => 'X']);
        $iar = $po->fresh()->iar;

        $otherCcis = User::factory()->create(['role' => 'ccis', 'status' => 'active']);
        $this->actingAs($otherCcis)->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 20])->assertForbidden();
        $this->actingAs($this->admin)->post(route('ccis.procurement.iar.accept', $iar), ['quantity_accepted' => 20])->assertForbidden();
        $this->assertSame('for_inspection', $iar->fresh()->status);
    }

    public function test_rejected_po_frees_the_pr_for_a_new_one(): void
    {
        $pr = $this->pendingPr();
        $this->actingAs($this->admin)->post(route('admin.ccis-requests.approve', $pr), ['unit_cost' => 2]);
        $this->actingAs($this->ccis)->post(route('ccis.procurement.po.store'), ['item_request_id' => $pr->id]);
        $po = $pr->fresh()->purchaseOrders()->first();

        $this->actingAs($this->admin)
            ->post(route('admin.po.reject', $po), ['review_remarks' => 'Over budget'])
            ->assertSessionHas('success');

        $this->assertSame('rejected', $po->fresh()->status);
        $this->assertSame(['raise_po', 'ccis'], $this->stage($pr));
    }
}
