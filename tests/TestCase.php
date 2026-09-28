<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests use RefreshDatabase, which wipes the database they run on.
     * Pin them to an in-memory SQLite database in code — environment
     * variables alone are not enough, because a DB_CONNECTION already set
     * in the shell wins over phpunit.xml and would point them at the real
     * MySQL database.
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
}
