<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Seed only once per test process. */
    private static bool $seeded = false;

    // Seeds before the traits start, so DatabaseTransactions doesn't wrap the seed (populate.sql ends with COMMIT).
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if (! app()->environment('testing')
            || $connection !== 'pgsql'
            || $database !== 'lbaw26162_test') {
            throw new RuntimeException(
                'Tests require the isolated PostgreSQL database lbaw26162_test.'
            );
        }

        if (! self::$seeded) {
            // schema.sql drops and recreates lbaw26162 inside the isolated test database.
            $this->seed();

            self::$seeded = true;
        }

        return parent::setUpTraits();
    }
}