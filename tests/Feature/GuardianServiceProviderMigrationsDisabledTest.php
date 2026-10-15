<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;

class GuardianServiceProviderMigrationsDisabledTest extends TestCase
{
    protected array $argv = [];

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('guardian.migrations', false);

        $this->argv = $_SERVER['argv'];

        if ($this->name() === 'test_rolling_back_does_not_load_it_either') {
            $_SERVER['argv'] = ['artisan', 'migrate:rollback'];
        }
    }

    protected function tearDown(): void
    {
        $_SERVER['argv'] = $this->argv;

        parent::tearDown();
    }

    public function test_the_migration_is_not_loaded_when_disabled(): void
    {
        $this->assertStringNotContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }

    public function test_rolling_back_does_not_load_it_either(): void
    {
        $this->assertStringNotContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }
}
