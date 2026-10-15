<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\Tests\TestCase;

class ActivityMigrationRollbackTest extends TestCase
{
    protected array $argv = [];

    protected function fortresses(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $this->argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['artisan', 'migrate:rollback'];

        parent::getEnvironmentSetUp($app);
    }

    protected function tearDown(): void
    {
        $_SERVER['argv'] = $this->argv;

        parent::tearDown();
    }

    public function test_rolling_back_finds_the_migration_once_no_fortress_has_the_plugin(): void
    {
        $this->assertStringContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }
}
