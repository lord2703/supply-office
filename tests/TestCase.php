<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

// Base class of the tests.
abstract class TestCase extends BaseTestCase
{
    // Starts the app on an in-memory test database.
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

    // Blocks real internet calls during the tests.
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    }
}
