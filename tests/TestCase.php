<?php

namespace Datalogix\GuardianActivity\Tests;

use Datalogix\GuardianActivity\ActivityServiceProvider;
use Datalogix\GuardianPluginKit\Testing\TestCase as GuardianTestCase;

/**
 * Guardian's own test case, with the plugin installed.
 */
abstract class TestCase extends GuardianTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), ActivityServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        if ($this->usesFixtureViews()) {
            $app['view']->prependNamespace('guardian', __DIR__.'/Fixtures/views/guardian');
        }

        parent::getEnvironmentSetUp($app);
    }

    protected function packageMigrationPaths(): array
    {
        return [
            dirname(__DIR__).'/database/migrations/2026_01_01_000006_create_account_events_table.php',
            ...parent::packageMigrationPaths(),
        ];
    }
}
