<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\PostgresConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;

// Tests for hosting on PostgreSQL with no permanent file storage (Render + Neon).
class HostedDeploymentTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\n\xE2\xE3\xCF\xD3\x00\xFF\ntrailer<<>>\n%%EOF\n";

    public function test_pdfs_can_be_kept_in_the_database(): void
    {
        config(['filesystems.attachments' => 'database']);
        Storage::fake('local');
        Storage::fake('public');
        $ccis = User::factory()->create();

        $this->actingAs($ccis)->post(route('ccis.activities.store'), [
            'name' => 'CCIS Day', 'attachment' => UploadedFile::fake()->createWithContent('design.pdf', self::PDF),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $activity = Activity::first();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(1, DB::table('stored_attachments')->where('path', $activity->attachment_path)->count());

        $res = $this->get($activity->attachment_url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(self::PDF, $res->streamedContent());
        $this->assertStringContainsString('design.pdf', $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));

        $this->post(route('ccis.activities.attach-pdf', $activity), [
            'attachment' => UploadedFile::fake()->createWithContent('second.pdf', self::PDF . 'v2'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('stored_attachments')->count());
        $this->assertSame(self::PDF . 'v2', $this->get($activity->fresh()->attachment_url)->streamedContent());

        auth()->logout();
        $this->get($activity->attachment_url)->assertRedirect(route('login'));
    }

    public function test_activity_log_search_ignores_upper_and_lower_case_on_postgresql(): void
    {
        $sql = $this->postgresSql(fn () => ActivityLog::search('Paper')->get());

        $this->assertStringContainsString('"description"::text ilike', $sql[0]);
    }

    public function test_migrations_are_valid_for_postgresql(): void
    {
        $sql = [];
        foreach (glob(database_path('migrations/*.php')) as $file) {
            // Only moves records, with no change to the tables.
            if (str_contains($file, 'prune_departments')) {
                continue;
            }
            $migration = require $file;
            array_push($sql, ...$this->postgresSql(fn () => $migration->up()));
        }
        $all = implode("\n", $sql);

        // PostgreSQL has no check (...) inside "alter column ... type", and no MySQL functions or backticks.
        $this->assertDoesNotMatchRegularExpression('/alter column "\w+" type varchar\(255\) check/', $all);
        $this->assertDoesNotMatchRegularExpression('/`|DATE_ADD/', $all);

        foreach ([
            'users_role_check'                   => "\"role\" in ('admin', 'ccis')",
            'request_messages_sender_role_check' => "\"sender_role\" in ('ccis', 'admin')",
            'purchase_orders_status_check'       => "\"status\" in ('pending', 'approved', 'processing', 'delivered', 'cancelled', 'rejected')",
            'transactions_type_check'            => "\"type\" in ('stock_in', 'stock_out')",
        ] as $constraint => $check) {
            $changes = array_values(array_filter($sql, fn ($q) => str_contains($q, $constraint)));
            $this->assertStringContainsString("drop constraint if exists \"$constraint\"", $changes[0]);
            $this->assertStringContainsString("add constraint \"$constraint\" check ($check)", end($changes));
        }
    }

    public function test_a_neon_connection_string_is_understood(): void
    {
        $config = (new \Illuminate\Support\ConfigurationUrlParser)->parseConfiguration(
            ['url' => 'postgresql://owner:p%40ss@ep-x.ap-southeast-1.aws.neon.tech/neondb?sslmode=require&channel_binding=require']
            + config('database.connections.pgsql')
        );

        $this->assertSame(
            ['pgsql', 'ep-x.ap-southeast-1.aws.neon.tech', 'neondb', 'owner', 'p@ss', 'require'],
            [$config['driver'], $config['host'], $config['database'], $config['username'], $config['password'], $config['sslmode']]
        );
    }

    // Returns the PostgreSQL queries of some code without sending them to a real database.
    private function postgresSql(callable $code): array
    {
        DB::purge('pgsql');
        DB::extend('pgsql', fn (array $config) => new PostgresConnection(new PDO('sqlite::memory:'), 'test', '', $config));
        DB::setDefaultConnection('pgsql');

        try {
            return array_column(DB::pretend($code), 'query');
        } finally {
            DB::setDefaultConnection('sqlite');
        }
    }
}
