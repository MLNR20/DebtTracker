<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $this->refuseRealDatabase($app);

        return $app;
    }

    /**
     * Tests wipe their database, so stop before touching one that is not
     * in memory or named as a test database.
     */
    private function refuseRealDatabase($app): void
    {
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with((string) $database, '_test')) {
            throw new \RuntimeException("Refusing to run tests against database [{$database}].");
        }
    }
}
