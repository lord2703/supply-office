<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\NotPwnedVerifier;
use Tests\TestCase;

// Tests for the security audit checklist items.
class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private const PUBLIC_ROUTES = ['/', 'login', 'logout', 'privacy', 'up'];

    public function test_every_route_needs_a_login_except_the_public_ones(): void
    {
        $public = [];
        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            if (in_array('auth', $middleware, true)) {
                continue;
            }
            $public[] = $route->uri();

            $this->assertContains($route->uri(), self::PUBLIC_ROUTES,
                "Route \"{$route->uri()}\" can be opened without signing in. Add the auth middleware, "
                . 'or add it to PUBLIC_ROUTES if it really must be public.');

            if ($route->uri() !== 'up') {
                $this->assertTrue(collect($middleware)->contains(fn ($m) => str_starts_with($m, 'throttle:')),
                    "Public route \"{$route->uri()}\" has no rate limit.");
            }
        }

        $this->assertNotContains('storage/{path}', $public);
    }

    public function test_breached_passwords_are_rejected(): void
    {
        $leaked = 'Summer2024';
        $hash = strtoupper(sha1($leaked));
        $this->app->instance(UncompromisedVerifier::class, new NotPwnedVerifier(
            (new HttpFactory)->fake(['api.pwnedpasswords.com/range/' . substr($hash, 0, 5) => (new HttpFactory)->response(substr($hash, 5) . ":52000\r\n")])
        ));
        $ccis = User::factory()->create();

        $this->actingAs($ccis)->put(route('ccis.profile.password.update'), [
            'current_password' => 'password', 'password' => $leaked, 'password_confirmation' => $leaked,
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $ccis->fresh()->password));

        $this->actingAs($ccis)->put(route('ccis.profile.password.update'), [
            'current_password' => 'password', 'password' => 'Unlisted2024x', 'password_confirmation' => 'Unlisted2024x',
        ])->assertSessionHas('success');
    }

    public function test_a_password_change_signs_out_other_sessions(): void
    {
        $ccis = User::factory()->create();
        $this->actingAs($ccis)->get(route('ccis.dashboard'))->assertOk();

        $ccis->forceFill(['password' => Hash::make('Changed2024x')])->save();

        $this->get(route('ccis.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_signing_in_as_someone_else_in_the_same_browser_works(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'boss']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $ccis = User::factory()->create(['name' => 'staff1']);
        $this->post(route('login.post'), ['username' => 'staff1', 'password' => 'password']);
        $this->get(route('ccis.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($ccis);
    }

    public function test_changing_your_own_password_keeps_you_signed_in(): void
    {
        $ccis = User::factory()->create();
        $this->actingAs($ccis)->get(route('ccis.dashboard'))->assertOk();
        $this->put(route('ccis.profile.password.update'), [
            'current_password' => 'password', 'password' => 'NewPass2024', 'password_confirmation' => 'NewPass2024',
        ])->assertSessionHas('success');
        $this->get(route('ccis.dashboard'))->assertOk();
    }

    public function test_an_admin_changing_their_own_password_on_the_users_page_stays_signed_in(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->put(route('admin.users.reset-password', $admin), [
            'password' => 'NewPass2024', 'password_confirmation' => 'NewPass2024',
        ])->assertSessionHas('success');
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_user_changes_are_logged_with_old_and_new_values(): void
    {
        $admin = User::factory()->admin()->create();
        $ccis = User::factory()->create(['name' => 'staff1']);

        $this->actingAs($admin)->put(route('admin.users.update', $ccis), [
            'name' => 'staff1', 'email' => $ccis->email, 'role' => 'admin', 'status' => 'inactive',
        ])->assertSessionHas('success');

        $log = ActivityLog::latest('id')->first();
        $this->assertSame('admin.users.update', $log->action);
        $this->assertSame('User: staff1', $log->subject);
        $this->assertStringContainsString('role: ccis → admin', $log->description);
        $this->assertStringContainsString('status: active → inactive', $log->description);
    }

    public function test_an_admin_can_reset_a_users_password(): void
    {
        $admin = User::factory()->admin()->create();
        $ccis = User::factory()->create(['name' => 'staff1']);
        $url = route('admin.users.reset-password', $ccis);
        $new = ['password' => 'NewPass2024', 'password_confirmation' => 'NewPass2024'];

        $this->actingAs($ccis)->put($url, $new)->assertForbidden();
        $this->actingAs($admin)->put($url, ['password' => 'short1', 'password_confirmation' => 'short1'])->assertSessionHasErrors('password');
        $this->actingAs($admin)->put($url, ['password_confirmation' => 'Different2024'] + $new)->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $ccis->fresh()->password));

        $this->actingAs($admin)->put($url, $new)->assertRedirect(route('admin.users.index'))->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewPass2024', $ccis->fresh()->password));

        $log = ActivityLog::latest('id')->first();
        $this->assertSame(['admin.users.reset-password', 'User: staff1'], [$log->action, $log->subject]);
        $this->assertStringNotContainsString('NewPass2024', $log->description);
    }

    public function test_users_cannot_change_their_own_role(): void
    {
        $ccis = User::factory()->create();
        $this->actingAs($ccis)->put(route('ccis.profile.update'), [
            'name' => $ccis->name, 'email' => $ccis->email, 'role' => 'admin', 'status' => 'active',
        ]);
        $this->assertSame('ccis', $ccis->fresh()->role);

        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        foreach ([['role' => 'ccis', 'status' => 'active'], ['role' => 'admin', 'status' => 'inactive']] as $change) {
            $this->actingAs($admin)->put(route('admin.users.update', $admin),
                ['name' => $admin->name, 'email' => $admin->email] + $change)->assertSessionHasErrors('error');
        }
        $this->assertSame(['admin', 'active'], [$admin->fresh()->role, $admin->fresh()->status]);
    }

    public function test_php_code_renamed_to_pdf_is_rejected(): void
    {
        Storage::fake('local');

        $path = storage_path('framework/testing/renamed-' . uniqid() . '.pdf');
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, "<?php echo 'not a PDF'; ?>\n");
        $renamed = new UploadedFile($path, 'design.pdf', 'application/pdf', null, true);

        $this->actingAs(User::factory()->create())->post(route('ccis.activities.store'), [
            'name' => 'CCIS Day', 'attachment' => $renamed,
        ])->assertSessionHasErrors('attachment');

        $this->assertSame(0, Activity::count());

        file_put_contents($path, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        $pdf = new UploadedFile($path, 'design.pdf', 'application/pdf', null, true);
        $this->post(route('ccis.activities.store'), ['name' => 'CCIS Day', 'attachment' => $pdf])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(1, Activity::count());
        @unlink($path);
    }

    public function test_http_redirects_to_https_when_enabled(): void
    {
        $this->get('http://localhost/login')->assertOk();

        config(['app.force_https' => true]);
        $this->get('http://localhost/login?x=1')->assertStatus(301)->assertRedirect('https://localhost/login?x=1');
        $this->post('http://localhost/login')->assertStatus(308);
        $this->get('https://localhost/login')->assertOk();
        $this->get('http://localhost/up')->assertOk();
    }

    public function test_errors_never_show_code_or_technical_details(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test-crash', fn () => throw new \RuntimeException('SQLSTATE[42S02]: secret table detail'));

        $page = $this->get('/_test-crash')->assertStatus(500)
            ->assertSee('Something went wrong')->assertSee('contact the Supply Office');
        foreach (['SQLSTATE', 'RuntimeException', 'secret table', base_path(), '.php', 'Stack trace'] as $leak) {
            $page->assertDontSee($leak, false);
        }

        $json = $this->getJson('/_test-crash')->assertStatus(500)->assertExactJson(['message' => 'Server Error']);
        $this->assertStringNotContainsString('SQLSTATE', $json->getContent());

        $this->get('/logout')->assertStatus(405)->assertSee('Request not accepted')->assertDontSee('MethodNotAllowed');
    }

    public function test_debug_mode_can_never_be_on_in_production(): void
    {
        $saved = [$_ENV, $_SERVER];
        try {
            foreach (['APP_ENV' => 'production', 'APP_DEBUG' => 'true'] as $key => $value) {
                $_ENV[$key] = $_SERVER[$key] = $value;
            }
            $this->assertFalse((require config_path('app.php'))['debug']);

            $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local';
            $this->assertTrue((require config_path('app.php'))['debug']);
        } finally {
            [$_ENV, $_SERVER] = $saved;
        }
    }

    public function test_sessions_revoke_signs_everyone_out(): void
    {
        config(['session.driver' => 'database']);
        $users = User::factory()->count(2)->create();
        DB::table('sessions')->insert([
            ['id' => 'a', 'user_id' => $users[0]->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'b', 'user_id' => $users[1]->id, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->artisan('sessions:revoke')->expectsConfirmation('Sign out ALL users on all devices?', 'no')->assertSuccessful();
        $this->assertSame(2, DB::table('sessions')->count());

        $this->artisan('sessions:revoke --force')->assertSuccessful();
        $this->assertSame(0, DB::table('sessions')->count());
        $this->assertSame(0, User::whereNotNull('remember_token')->count());
        $this->assertSame('sessions.revoke', ActivityLog::latest('id')->value('action'));
    }

    public function test_seeder_never_resets_passwords_and_uses_no_default_in_production(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('name', 'admin')->first();
        $this->assertTrue(Hash::check('password', $admin->password));

        $admin->update(['password' => Hash::make('Changed2024x')]);
        $this->seed(UserSeeder::class);
        $this->assertTrue(Hash::check('Changed2024x', $admin->fresh()->password));

        User::query()->delete();
        $this->app['env'] = 'production';
        try {
            $this->app->make(UserSeeder::class)->run();
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertFalse(Hash::check('password', User::where('name', 'admin')->value('password')));
        $this->assertFalse(Hash::check('password', User::where('name', 'ccis')->value('password')));
    }
}
