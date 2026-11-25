<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = getenv('FITDAILY_TEST_MYSQL_DATABASE');
        if ($database !== false) {
            if (preg_match('/^fitdaily_test(?:_[a-z0-9_]+)?$/D', $database) !== 1) {
                throw new RuntimeException('MySQL tests require a disposable fitdaily_test schema.');
            }
            $app['config']->set('database.connections.mysql.url', null);
            $app['config']->set('database.connections.mysql.database', $database);
            $app['config']->set('database.default', 'mysql');
        }

        return $app;
    }
}
