<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');
        $database = $config->get('database.connections.mysql.database');

        if (! $app->environment('testing')
            || $config->get('database.default') !== 'mysql'
            || $config->get('database.connections.mysql.url')
            || ! is_string($database)
            || ! preg_match('/\A[a-zA-Z0-9_]+_testing\z/', $database)
        ) {
            throw new RuntimeException('Gunakan MySQL khusus pengujian dengan nama berakhiran _testing.');
        }

        $config->set('whatsapp.enabled', false);

        return $app;
    }
}
