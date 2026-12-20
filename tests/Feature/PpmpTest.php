<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Notification;
use App\Models\Ppmp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests for the Project Procurement Management Plan (PPMP).
class PpmpTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $ccis;

    // Creates the users and signs in CCIS.
    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->ccis  = User::factory()->create();
        $this->actingAs($this->ccis);
    }

    // Gets the fields of a new PPMP.
    private function details(array $changes = []): array
    {
        return $changes + ['fiscal_year' => now()->year, 'type' => 'indicative', 'end_user' => 'Extension Unit',
            'unit_head' => 'Juan Cruz', 'unit_head_title' => 'Extension Coordinator'];
    }

    // Gets the fields of an item.
    private function item(array $changes = []): array
    {
        return $changes + ['item_name' => 'A4 Bond Paper', 'quantity' => 20, 'unit' => 'ream', 'unit_cost' => 250.5,
            'description' => 'Paper for office forms', 'object_of_expenditure' => 'Office Supplies Expenses', 'project_type' => 'Goods',
            'mode_of_procurement' => 'Small Value Procurement', 'procurement_start' => '11/2026', 'procurement_end' => '01/2027',
            'expected_delivery' => 'As needed', 'source_of_funds' => 'Internally Generated Funds', 'fund_code' => '05'];
    }

    // Starts a PPMP with one item.
    private function plan(string $unit = 'Extension Unit'): Ppmp
    {
        $this->post(route('ccis.ppmp.store'), $this->details(['end_user' => $unit]))->assertSessionHasNoErrors();
        $ppmp = Ppmp::latest('id')->first();
        $this->post(route('ccis.ppmp.items.store', $ppmp), $this->item())->assertSessionHasNoErrors();

        return $ppmp;
    }

    public function test_the_ppmp_comes_first_on_the_ccis_side_until_it_is_approved(): void
    {
        $this->get('/ccis/procurement')->assertOk()->assertSee('New PPMP')->assertSee('No PPMP yet');
        $this->get('/ccis/procurement/purchase-requests')->assertOk()->assertSee('Step 1: prepare the PPMP');

        $ppmp = $this->plan();
        $this->get('/ccis/procurement/purchase-requests')->assertSee('is not approved yet');

        $ppmp->update(['status' => 'approved']);
        $this->get('/ccis/procurement')->assertOk()->assertSee('New Activity Design')->assertSee('Your requests should follow its schedule');
    }

    public function test_a_ppmp_is_made_submitted_returned_and_approved(): void
    {
        $item = InventoryItem::create(['name' => 'A4 Bond Paper', 'category' => 'Stationery', 'unit' => 'ream', 'quantity' => 5, 'reorder_level' => 1]);
        $ppmp = $this->plan();
        $this->assertSame([1, 'draft', $item->id], [$ppmp->number, $ppmp->status, $ppmp->items[0]->inventory_item_id]);

        // Drafts are only for CCIS.
        $this->actingAs($this->admin)->get('/admin/procurement/ppmp')->assertOk()->assertDontSee('Extension Unit');
        $this->get(route('admin.ppmp.print', $ppmp))->assertNotFound();

        $this->actingAs($this->ccis)->get('/ccis/procurement/ppmp')->assertOk()
            ->assertSee('PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP) NO. 1')->assertSee('Paper for office forms')->assertSee('5,010.00');
        $this->post(route('ccis.ppmp.submit', $ppmp))->assertSessionHas('success');
        $this->assertSame('/admin/procurement/ppmp?ppmp=' . $ppmp->id, Notification::where('user_id', $this->admin->id)->latest('id')->value('link'));

        // It can't be changed while it is being reviewed.
        $this->post(route('ccis.ppmp.items.store', $ppmp), $this->item())->assertSessionHas('error');
        $this->delete(route('ccis.ppmp.destroy', $ppmp))->assertSessionHas('error');
        $this->assertSame(1, $ppmp->items()->count());

        $this->actingAs($this->admin)->get('/admin/procurement/ppmp')->assertOk()->assertSee('Extension Unit')->assertSee('Return to CCIS');
        $this->post(route('admin.ppmp.return', $ppmp), ['remarks' => ''])->assertSessionHasErrors('remarks');
        $this->post(route('admin.ppmp.return', $ppmp), ['remarks' => 'Lower the quantity'])->assertSessionHas('success');

        $this->actingAs($this->ccis)->get('/ccis/procurement/ppmp')->assertSee('Lower the quantity');
        $this->put(route('ccis.ppmp.items.update', [$ppmp, $ppmp->items[0]]), $this->item(['quantity' => 10]))->assertSessionHas('success');
        $this->post(route('ccis.ppmp.submit', $ppmp))->assertSessionHas('success');

        $this->actingAs($this->admin)->post(route('admin.ppmp.approve', $ppmp))->assertSessionHas('success');
        $this->post(route('admin.ppmp.approve', $ppmp))->assertSessionHas('error');
        $this->assertSame(['approved', $this->admin->id], [$ppmp->fresh()->status, $ppmp->fresh()->reviewed_by]);
        $this->assertSame('PPMP Approved', Notification::where('user_id', $this->ccis->id)->latest('id')->value('title'));
    }

    public function test_the_next_ppmp_gets_the_next_number_and_the_same_items(): void
    {
        $first = $this->plan();
        $this->post(route('ccis.ppmp.store'), $this->details())->assertSessionHasErrors('fiscal_year');
        $this->assertSame(1, Ppmp::count());

        $first->update(['status' => 'approved']);
        $this->post(route('ccis.ppmp.store'), $this->details(['type' => 'final', 'copy_items' => 1]))->assertSessionHasNoErrors();
        $second = Ppmp::latest('id')->first();
        $this->assertSame([2, 'final', 'A4 Bond Paper'], [$second->number, $second->type, $second->items[0]->item_name]);
        $this->assertSame(1, $first->items()->count());

        // Another unit has its own numbers.
        $this->post(route('ccis.ppmp.store'), $this->details(['end_user' => 'Research Unit']))->assertSessionHasNoErrors();
        $this->assertSame(1, Ppmp::latest('id')->first()->number);
    }

    public function test_wrong_item_details_are_refused(): void
    {
        $ppmp = $this->plan();

        foreach ([
            'procurement_start' => '13/2026', 'procurement_end' => '10/2026', 'expected_delivery' => 'soon', 'quantity' => 0,
            'unit_cost' => 0, 'mode_of_procurement' => 'Shopping', 'project_type' => 'Other', 'item_name' => '',
        ] as $field => $wrong) {
            $this->post(route('ccis.ppmp.items.store', $ppmp), $this->item([$field => $wrong]))->assertSessionHasErrors($field);
        }
        $this->assertSame(1, $ppmp->items()->count());
    }

    public function test_an_empty_ppmp_cannot_be_submitted_and_a_draft_can_be_deleted(): void
    {
        $ppmp = $this->plan();
        $this->delete(route('ccis.ppmp.items.destroy', [$ppmp, $ppmp->items[0]]))->assertSessionHas('success');
        $this->post(route('ccis.ppmp.submit', $ppmp))->assertSessionHas('error');

        $this->delete(route('ccis.ppmp.destroy', $ppmp))->assertSessionHas('success');
        $this->assertSame(0, Ppmp::count());
    }

    public function test_other_departments_and_the_other_portal_are_kept_out(): void
    {
        $ppmp  = $this->plan();
        $other = $this->plan('Research Unit');

        // An item can only be changed through its own PPMP.
        $this->put(route('ccis.ppmp.items.update', [$ppmp, $other->items[0]]), $this->item())->assertNotFound();

        $other->update(['department_id' => Department::create(['name' => 'Registrar'])->id]);
        $this->get(route('ccis.ppmp.print', $other))->assertForbidden();
        $this->post(route('ccis.ppmp.submit', $other))->assertForbidden();
        $this->post(route('admin.ppmp.approve', $ppmp))->assertForbidden();
        $this->actingAs($this->admin)->post(route('ccis.ppmp.submit', $ppmp))->assertForbidden();
    }

    public function test_the_printed_ppmp_is_the_sideways_form(): void
    {
        $this->get(route('ccis.ppmp.print', $this->plan()))->assertOk()
            ->assertSee('size: 297mm 210mm', false)->assertSee('images/ua-logo.png', false)->assertSee('images/iso-badge.png', false)
            ->assertSee('PROCUREMENT PROJECT DETAILS')->assertSee('PROJECTED TIMELINE (MM/YYYY)')->assertSee('FUNDING DETAILS')
            ->assertSee('Extension Unit')->assertSee('As needed')->assertSee('5,010.00')->assertSee('Juan Cruz')->assertDontSee('Remove');
    }
}
