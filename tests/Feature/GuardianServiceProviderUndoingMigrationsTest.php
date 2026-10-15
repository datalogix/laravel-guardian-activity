<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\Tests\TestCase;

class GuardianServiceProviderUndoingMigrationsTest extends TestCase
{
    protected array $argv = [];

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $this->argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'migrate:rollback'];
    }

    protected function tearDown(): void
    {
        $_SERVER['argv'] = $this->argv;

        parent::tearDown();
    }

    public function test_rolling_back_finds_the_migration_once_no_fortress_uses_the_plugin(): void
    {
        $this->assertStringContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }
}
