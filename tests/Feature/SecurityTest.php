<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\ItemRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Security headers, rate limits, private uploads, CSV export and passwords. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers(): void
    {
        $res = $this->get(route('login'))->assertOk();

        $csp = $res->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $res->assertHeader('X-Frame-Options', 'DENY');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'same-origin');
        $res->assertHeaderMissing('X-Powered-By');
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post(route('login.post'), ['username' => 'nobody', 'password' => 'wrong-pass']);
        }

        $this->post(route('login.post'), ['username' => 'nobody', 'password' => 'wrong-pass'])
            ->assertSessionHasErrors(['username' => 'Too many login attempts. Please wait a minute and try again.']);
    }

    public function test_actions_are_rate_limited_per_user(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 60) as $i) {
            $this->actingAs($user)->postJson(route('notifications.markAllRead'))->assertOk();
        }
        $this->actingAs($user)->postJson(route('notifications.markAllRead'))->assertStatus(429);

        // Reading pages has its own, larger allowance
        $this->actingAs($user)->getJson(route('notifications.fetch'))->assertOk();

        // Another user is not affected
        $this->actingAs(User::factory()->create())->postJson(route('notifications.markAllRead'))->assertOk();
    }

    public function test_form_posts_over_the_limit_get_a_message(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (range(1, 60) as $i) {
            $this->actingAs($admin)->put(route('admin.settings.update'), ['system_name' => 'x']);
        }

        $this->actingAs($admin)->from(route('admin.settings.index'))
            ->put(route('admin.settings.update'), ['system_name' => 'x'])
            ->assertRedirect(route('admin.settings.index'))
            ->assertSessionHas('error', 'Too many requests. Please wait a moment and try again.');
    }

    public function test_chat_messages_are_rate_limited(): void
    {
        $ccis = User::factory()->create();
        $req = ItemRequest::create([
            'requester_id' => $ccis->id, 'department_id' => Department::ccisId(), 'item_description' => 'Paper',
            'category' => 'Stationery', 'unit' => 'reams', 'quantity_requested' => 1, 'purpose' => 'x', 'status' => 'pending',
        ]);
        User::factory()->admin()->create();

        foreach (range(1, 20) as $i) {
            $this->actingAs($ccis)->postJson(route('ccis.requests.message', $req), ['message' => "hi $i"])->assertOk();
        }
        $this->actingAs($ccis)->postJson(route('ccis.requests.message', $req), ['message' => 'one more'])
            ->assertStatus(429)->assertJsonPath('message', 'Too many requests. Please wait a moment and try again.');
    }

    public function test_activity_pdfs_are_private_and_need_a_login(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $ccis = User::factory()->create();

        $this->actingAs($ccis)->post(route('ccis.activities.store'), [
            'name'       => 'CCIS Day',
            'attachment' => UploadedFile::fake()->create('design.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $activity = Activity::first();
        Storage::disk('local')->assertExists($activity->attachment_path);
        Storage::disk('public')->assertMissing($activity->attachment_path);
        $this->assertSame(route('activity-designs.attachment', $activity), $activity->attachment_url);

        auth()->logout();
        $this->get($activity->attachment_url)->assertRedirect(route('login'));

        $this->actingAs($ccis)->get($activity->attachment_url)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs(User::factory()->admin()->create())->get($activity->attachment_url)->assertOk();
    }

    public function test_only_pdfs_can_be_uploaded(): void
    {
        Storage::fake('local');
        $ccis = User::factory()->create();

        $this->actingAs($ccis)->post(route('ccis.activities.store'), [
            'name'       => 'CCIS Day',
            'attachment' => UploadedFile::fake()->create('design.pdf.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('attachment');

        $this->assertSame(0, Activity::count());
    }

    public function test_csv_export_neutralises_formulas(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", CsvExport::cell('=HYPERLINK("x")'));
        $this->assertSame("'+1+1", CsvExport::cell('+1+1'));
        $this->assertSame("'@SUM(A1)", CsvExport::cell('@SUM(A1)'));
        $this->assertSame('-5', CsvExport::cell('-5'));
        $this->assertSame(12, CsvExport::cell(12));
        $this->assertSame('Bond paper', CsvExport::cell('Bond paper'));

        $admin = User::factory()->admin()->create();
        $item = InventoryItem::create(['name' => 'Paper', 'category' => 'Stationery', 'unit' => 'reams',
            'quantity' => 5, 'reorder_level' => 1, 'created_by' => $admin->id]);
        Transaction::create(['inventory_item_id' => $item->id, 'department_id' => Department::ccisId(),
            'processed_by' => $admin->id, 'quantity' => 1, 'recipient' => '=cmd|calc', 'type' => 'stock_out']);

        $csv = $this->actingAs($admin)->get(route('admin.transactions.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd|calc", $csv);
    }

    public function test_new_passwords_need_letters_and_numbers(): void
    {
        $admin = User::factory()->admin()->create();
        $base = ['name' => 'newuser', 'email' => 'new@example.com', 'role' => 'ccis', 'status' => 'active'];

        $this->actingAs($admin)->post(route('admin.settings.users.store'),
            $base + ['password' => 'onlyletters', 'password_confirmation' => 'onlyletters'])
            ->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.settings.users.store'),
            $base + ['password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasErrors('password');
        $this->actingAs($admin)->post(route('admin.settings.users.store'),
            $base + ['password' => 'supply2026', 'password_confirmation' => 'supply2026'])
            ->assertSessionHasNoErrors();
    }
}
