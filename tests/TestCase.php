<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Runs every test on an in-memory SQLite database. RefreshDatabase wipes
     * the database a test runs on, and a DB_CONNECTION set in the shell would
     * otherwise override phpunit.xml and point the tests at the real database.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['db']->purge();

        if ($app['db']->connection()->getDriverName() !== 'sqlite'
            || $app['db']->connection()->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Refusing to run tests on a real database.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // No real internet calls: the breached-password check finds nothing
        // unless a test fakes a match.
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    }
}
