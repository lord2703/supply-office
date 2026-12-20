<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Iar;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\PurchaseOrder;
use App\Models\Ris;
use App\Models\Setting;
use App\Models\User;
use App\Support\PrintForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests for the printed PR, PO, IAR and RIS.
class PrintFormTest extends TestCase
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

    // Creates a Purchase Request item.
    private function pr(array $values = []): ItemRequest
    {
        return ItemRequest::create($values + [
            'requester_id' => $this->ccis->id, 'department_id' => Department::ccisId(), 'item_description' => 'Spaghetti',
            'category' => 'Food', 'unit' => 'pack', 'quantity_requested' => 31, 'unit_cost' => 55, 'purpose' => 'Inhouse Review', 'status' => 'pending',
        ]);
    }

    public function test_items_submitted_together_are_printed_on_one_purchase_request(): void
    {
        $first = $this->pr();
        $this->pr(['item_description' => 'Softdrink', 'quantity_requested' => 31, 'unit_cost' => 20]);
        $this->pr(['item_description' => 'Refused mamon', 'status' => 'disapproved']);
        $this->pr(['item_description' => 'Other purpose', 'purpose' => 'Seminar']);
        $this->pr(['item_description' => 'Other person', 'requester_id' => $this->admin->id]);
        $this->travel(5)->minutes();
        $this->pr(['item_description' => 'Submitted later']);

        foreach ([[$this->admin, 'admin.ccis-requests.print'], [$this->ccis, 'ccis.requests.print']] as [$user, $route]) {
            $this->actingAs($user)->get(route($route, $first))->assertOk()
                ->assertSee('PURCHASE REQUEST')->assertSee('Appendix 60')->assertSee('PR-0001 to PR-0002')
                ->assertSee('Spaghetti')->assertSee('1,705.00')->assertSee('Softdrink')->assertSee('2,325.00')
                ->assertDontSee('Refused mamon')->assertDontSee('Other purpose')->assertDontSee('Other person')->assertDontSee('Submitted later');
        }
    }

    public function test_ccis_can_print_only_its_own_purchase_requests(): void
    {
        $pr = $this->pr();

        $this->actingAs(User::factory()->create())->get(route('ccis.requests.print', $pr))->assertForbidden();
        $this->actingAs($this->ccis)->get(route('admin.ccis-requests.print', $pr))->assertForbidden();
    }

    public function test_every_form_has_both_logos_and_the_officials_and_paper_of_the_settings(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'system_name' => 'Supply Office', 'institution' => 'UA', 'low_stock_threshold' => 10, 'per_page' => 15,
            'paper_size' => 'folio', 'campus_director' => 'Dir. Cruz, PhD', 'campus_director_title' => 'Campus Director',
            'supply_custodian' => 'Custodian Reyes', 'chief_accountant' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull(Setting::get('chief_accountant'));

        $pr   = $this->pr(['status' => 'approved']);
        $item = InventoryItem::create(['name' => 'Spaghetti', 'category' => 'Food', 'unit' => 'pack', 'quantity' => 40, 'reorder_level' => 1]);
        $po   = PurchaseOrder::create(['item_request_id' => $pr->id, 'item_description' => 'Spaghetti', 'category' => 'Food', 'unit' => 'pack',
            'quantity' => 31, 'unit_cost' => 55, 'total_cost' => 1705, 'status' => 'delivered', 'created_by' => $this->ccis->id, 'delivered_at' => now()]);
        $iar  = Iar::create(['purchase_order_id' => $po->id, 'item_description' => 'Spaghetti', 'quantity_delivered' => 31, 'quantity_accepted' => 30,
            'delivery_type' => 'partial', 'status' => 'partial', 'created_by' => $this->ccis->id]);
        $ris  = Ris::create(['inventory_item_id' => $item->id, 'department_id' => Department::ccisId(), 'requested_by' => $this->ccis->id,
            'quantity_requested' => 30, 'purpose' => 'Inhouse Review', 'status' => 'pending']);

        foreach ([
            route('admin.ccis-requests.print', $pr) => ['Appendix 60', 'PURCHASE REQUEST', 'Dir. Cruz, PhD'],
            route('admin.po.print', $po)            => ['Appendix 61', 'PURCHASE ORDER', 'One Thousand Seven Hundred Five Pesos Only', 'Dir. Cruz, PhD'],
            route('admin.iar.print', $iar)          => ['Appendix 62', 'INSPECTION AND ACCEPTANCE REPORT', '30 pack', 'Custodian Reyes'],
            route('admin.ris.print', $ris)          => ['Appendix 63', 'REQUISITION AND ISSUE SLIP', 'Dir. Cruz, PhD', 'Custodian Reyes'],
        ] as $url => $texts) {
            $page = $this->get($url)->assertOk()->assertSee('images/ua-logo.png', false)->assertSee('images/iso-badge.png', false)
                ->assertSee('size: 215.9mm 330.2mm', false)->assertDontSee('DAISY');
            foreach ($texts as $text) {
                $page->assertSee($text);
            }
        }
    }

    public function test_the_name_ccis_enters_is_printed_as_the_requester(): void
    {
        $item = InventoryItem::create(['name' => 'Pen', 'category' => 'Stationery', 'unit' => 'pcs', 'quantity' => 9, 'reorder_level' => 1]);
        $this->actingAs($this->ccis);

        // The name is required.
        $items = ['items' => [['inventory_item_id' => $item->id, 'quantity_requested' => 2]], 'purpose' => 'Exam'];
        $this->post(route('ccis.requests.store'), $items)->assertSessionHasErrors('requester_name');
        $this->post(route('ccis.procurement.ris.store'), ['inventory_item_id' => $item->id, 'quantity_requested' => 2, 'purpose' => 'Exam'])
            ->assertSessionHasErrors('requester_name');

        $this->post(route('ccis.requests.store'), $items + ['requester_name' => 'Ana Reyes', 'requester_title' => 'Instructor I'])->assertSessionHasNoErrors();
        $pr = ItemRequest::first();
        $this->get(route('ccis.requests.print', $pr))->assertOk()->assertSee('Ana Reyes')->assertSee('Instructor I')->assertSee('PORFERIO S. BANGCAYA, PhD');

        // The next form starts with the last name used.
        $this->get('/ccis/procurement/requisitions')->assertOk()->assertSee('value="Ana Reyes"', false);

        // The requisition of a delivery keeps the name of its Purchase Request.
        $pr->update(['status' => 'approved']);
        $po  = PurchaseOrder::create(['item_request_id' => $pr->id, 'item_description' => 'Pen', 'category' => 'Stationery', 'unit' => 'pcs',
            'quantity' => 2, 'unit_cost' => 5, 'total_cost' => 10, 'status' => 'delivered', 'created_by' => $this->ccis->id]);
        $iar = Iar::create(['purchase_order_id' => $po->id, 'item_description' => 'Pen', 'quantity_delivered' => 2, 'quantity_accepted' => 2,
            'status' => 'accepted', 'created_by' => $this->ccis->id]);
        $this->post(route('ccis.procurement.iar.request-ris', $iar))->assertSessionHas('success');
        $this->get(route('ccis.procurement.ris.print', Ris::first()))->assertOk()->assertSee('Ana Reyes')->assertSee('Instructor I');

        $this->actingAs($this->admin)->get('/admin/procurement/requisitions')->assertOk()->assertSee('Ana Reyes');
        $this->get('/admin/procurement/purchase-requests')->assertOk()->assertSee('Ana Reyes');
    }

    public function test_an_unknown_paper_size_is_refused(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'system_name' => 'Supply Office', 'institution' => 'UA', 'low_stock_threshold' => 10, 'per_page' => 15, 'paper_size' => 'a3',
        ])->assertSessionHasErrors('paper_size');
    }

    // Saves a custom paper size.
    private function saveCustomPaper(mixed $width, mixed $height, string $unit): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'system_name' => 'Supply Office', 'institution' => 'UA', 'low_stock_threshold' => 10, 'per_page' => 15,
            'paper_size' => 'custom', 'paper_width' => $width, 'paper_height' => $height, 'paper_unit' => $unit,
        ]);
    }

    public function test_forms_shrink_to_fit_a_custom_paper_size(): void
    {
        $pr = $this->pr();

        $this->saveCustomPaper(5.5, 8.5, 'in')->assertSessionHasNoErrors();
        $this->get(route('admin.ccis-requests.print', $pr))->assertOk()->assertSee('size: 139.7mm 215.9mm', false);
        $this->assertSame(0.622, PrintForm::page()['zoom']);
        $this->assertFalse(PrintForm::isShort());
        $this->get(route('admin.settings.index'))->assertOk()->assertSee('value="5.5"', false)->assertSee('<option value="custom" selected>', false);

        // Too short for one page: full size, with few blank rows, continued on the next page.
        $this->saveCustomPaper(210, 148, 'mm')->assertSessionHasNoErrors();
        $this->get(route('admin.ccis-requests.print', $pr))->assertOk()->assertSee('size: 210mm 148mm', false);
        $this->assertEquals([1, 5], [PrintForm::page()['zoom'], PrintForm::rows(22)]);

        // A sideways form stays sideways.
        $this->assertEquals([210, 148], [PrintForm::page(true)['width'], PrintForm::page(true)['height']]);
    }

    public function test_the_usual_papers_print_at_full_size(): void
    {
        foreach (array_keys(PrintForm::PAPERS) as $size) {
            Setting::saveMany(['paper_size' => $size]);
            $this->assertEquals([1, 1, 22], [PrintForm::page()['zoom'], PrintForm::page(true)['zoom'], PrintForm::rows(22)], $size);
        }
    }

    public function test_a_custom_paper_size_must_be_complete_and_reasonable(): void
    {
        $this->saveCustomPaper('', 8.5, 'in')->assertSessionHasErrors('paper_width');
        $this->saveCustomPaper(5.5, 210, 'in')->assertSessionHasErrors('paper_height');
        $this->saveCustomPaper(5.5, 210, 'mm')->assertSessionHasErrors('paper_width');
        $this->saveCustomPaper(5.5, 8.5, 'cm')->assertSessionHasErrors('paper_unit');
        $this->assertSame('a4', Setting::get('paper_size'));
    }

    public function test_amounts_are_written_in_words(): void
    {
        $this->assertSame('Four Thousand Six Hundred Thirty Pesos Only', PrintForm::inWords(4630));
        $this->assertSame('Twenty-One Pesos and 05/100 Only', PrintForm::inWords('21.05'));
        $this->assertSame('One Peso Only', PrintForm::inWords(1));
        $this->assertSame('', PrintForm::inWords(0));
    }
}
