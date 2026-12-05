<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFixtures;

/**
 * Base class for characterization tests.
 *
 * These tests rebuild the database (migrate:fresh) before running, so they
 * are guarded twice:
 *   1. They only run on MySQL/MariaDB. On any other driver (for example the
 *      default in-memory SQLite) they are SKIPPED, so a plain `php artisan test`
 *      keeps working exactly as before.
 *   2. They REFUSE to run unless the database name ends in "_test".
 */
abstract class MysqlFeatureTestCase extends TestCase
{
    use RefreshDatabase, BuildsFixtures;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped(
                'Characterization tests need MySQL. Run: vendor/bin/phpunit -c phpunit.mysql.xml'
            );
        }

        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_test')) {
            throw new \RuntimeException(
                "Refusing to run: database '{$database}' does not end with '_test'. " .
                'These tests wipe the database. Use phpunit.mysql.xml (easysalepoints_test).'
            );
        }
    }
}
