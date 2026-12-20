<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Ris;
use App\Models\Transaction;
use App\Models\User;
use App\Support\ReportPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tests for the filters of the Supply Office reports.
class ReportFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    // Creates the admin, two items and an issue record for each.
    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Supply Head']);

        foreach ([['Bond Paper', 'Paper', 20, 'CCIS Office'], ['Blue Ballpen', 'Writing', 0, 'Registrar']] as [$name, $category, $quantity, $recipient]) {
            $item = InventoryItem::create(['name' => $name, 'category' => $category, 'unit' => 'pc', 'quantity' => $quantity, 'reorder_level' => 5]);
            Transaction::create([
                'inventory_item_id' => $item->id, 'processed_by' => $this->admin->id, 'quantity' => 2,
                'type' => 'stock_out', 'source' => 'manual', 'recipient' => $recipient,
            ]);
        }
        $this->actingAs($this->admin);
    }

    // Checks that Print and Export both list only the expected item.
    private function assertOnly(string $shown, string $hidden, array $filters): void
    {
        $this->get(route('admin.reports.print', $filters))->assertOk()->assertSee($shown)->assertDontSee($hidden);

        $csv = $this->get(route('admin.reports.export', $filters))->assertOk()->streamedContent();
        $this->assertStringContainsString($shown, $csv);
        $this->assertStringNotContainsString($hidden, $csv);
    }

    public function test_the_iur_print_and_export_follow_the_filters(): void
    {
        $this->assertOnly('Bond Paper', 'Blue Ballpen', ['type' => 'iur', 'category' => 'Paper']);
        $this->assertOnly('Blue Ballpen', 'Bond Paper', ['type' => 'iur', 'recipient' => 'Registrar']);
        $this->assertOnly('Blue Ballpen', 'Bond Paper', ['type' => 'iur', 'search' => 'BALLPEN']);

        $this->get(route('admin.reports.print', ['type' => 'iur', 'category' => 'Paper', 'recipient' => 'Registrar']))
            ->assertOk()->assertSee('No transactions found for the selected filters.');
        $this->get(route('admin.reports.print', ['type' => 'iur']))->assertOk()
            ->assertSee('Bond Paper')->assertSee('Blue Ballpen')->assertSee('All Recipients');
    }

    public function test_the_inventory_print_and_export_follow_the_filters(): void
    {
        $this->assertOnly('Bond Paper', 'Blue Ballpen', ['type' => 'inventory', 'category' => 'Paper']);
        $this->assertOnly('Blue Ballpen', 'Bond Paper', ['type' => 'inventory', 'status' => 'Out of Stock']);
        $this->assertOnly('Blue Ballpen', 'Bond Paper', ['type' => 'inventory', 'search' => 'ballpen']);

        $this->from(route('admin.reports.index'))->get(route('admin.reports.print', ['status' => 'banana']))
            ->assertSessionHasErrors('status');
    }

    public function test_the_iur_choices_stay_when_the_dates_change(): void
    {
        $this->get(route('admin.reports.index', [
            'tab' => 'iur', 'date_from' => '2000-01-01', 'date_to' => '2000-01-31', 'category' => 'Paper', 'recipient' => 'CCIS Office',
        ]))->assertOk()
            ->assertSee('<option value="Paper" selected>Paper</option>', false)
            ->assertSee('<option value="CCIS Office" selected>CCIS Office</option>', false)
            ->assertSee('No records found.');
    }

    // Creates a requisition of CCIS on a date.
    private function ris(string $item, string $date, array $values = []): Ris
    {
        $this->travelTo($date);

        return Ris::create($values + [
            'inventory_item_id' => InventoryItem::where('name', $item)->value('id'), 'department_id' => Department::ccisId(),
            'requested_by' => $this->admin->id, 'quantity_requested' => 4, 'purpose' => 'Exam', 'status' => 'pending',
        ]);
    }

    public function test_the_ccis_requisitions_are_summarized_for_the_period(): void
    {
        $this->ris('Bond Paper', '2026-02-01 00:05:00', ['status' => 'issued', 'quantity_issued' => 3]);
        $this->ris('Bond Paper', '2026-02-28 23:50:00');
        $this->ris('Blue Ballpen', '2026-03-01 08:00:00', ['status' => 'denied']);

        $february = ['date_from' => '2026-02-01', 'date_to' => '2026-02-28'];
        $page = $this->get(route('admin.reports.index', ['tab' => 'ris'] + $february))->assertOk()
            ->assertSee('Summary of CCIS Requisitions')->assertSee('February 2026');
        $this->assertSame([['name' => 'Bond Paper', 'unit' => 'pc', 'count' => 2, 'requested' => 8, 'issued' => 3]], $page->viewData('risSummary')['items']->all());
        $this->assertSame('ris', $page->viewData('tab'));

        $this->assertOnly('Bond Paper', 'Blue Ballpen', ['type' => 'ris'] + $february);
        $this->assertOnly('Blue Ballpen', 'Bond Paper', ['type' => 'ris', 'ris_status' => 'denied']);
        $this->from(route('admin.reports.index'))->get(route('admin.reports.print', ['type' => 'ris', 'ris_status' => 'x']))
            ->assertSessionHasErrors('ris_status');
    }

    public function test_every_printed_report_has_the_official_header(): void
    {
        foreach (['inventory' => 'Inventory Report', 'iur' => 'Issue Utilization Report (IUR)', 'ris' => 'Summary of CCIS Requisitions'] as $type => $title) {
            $this->get(route('admin.reports.print', ['type' => $type]))->assertOk()->assertSee($title)
                ->assertSee('Tario-Lim Memorial Campus')->assertSee('images/ua-logo.png', false)->assertSee('images/iso-badge.png', false);
        }
    }

    public function test_the_quick_periods_and_their_names(): void
    {
        $this->travelTo('2026-03-31 10:00:00');
        $quick = ReportPeriod::quick();

        $this->assertSame(['2026-03-31', '2026-03-31'], $quick['Today']);
        $this->assertSame(['2026-03-30', '2026-04-05'], $quick['This Week']);
        $this->assertSame(['2026-02-01', '2026-02-28'], $quick['Last Month']);
        $this->assertSame('February 2026', ReportPeriod::label(...$quick['Last Month']));
        $this->assertSame('Year 2026', ReportPeriod::label(...$quick['This Year']));
        $this->assertSame('March 31, 2026', ReportPeriod::label(...$quick['Today']));
        $this->assertSame('From March 1, 2026', ReportPeriod::label('2026-03-01', null));
        $this->assertSame('All dates', ReportPeriod::label(null, null));
    }
}
