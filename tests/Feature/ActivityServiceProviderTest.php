<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Datalogix\GuardianPluginKit\Testing\Attributes\WithFortresses;
use Illuminate\Console\Scheduling\Schedule;

class ActivityServiceProviderTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function withoutThePlugin(): array
    {
        return [Fortress::make()->basic()];
    }

    protected function scheduled(): string
    {
        return collect($this->app->make(Schedule::class)->events())->map(fn ($event) => $event->command ?? '')->implode('|');
    }

    public function test_the_migration_is_loaded_with_the_plugin(): void
    {
        $this->assertStringContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }

    #[WithFortresses('withoutThePlugin')]
    public function test_the_migration_is_not_loaded_without_the_plugin(): void
    {
        $this->assertStringNotContainsString('create_account_events_table', implode('|', $this->app->make('migrator')->paths()));
    }

    public function test_pruning_is_scheduled_with_the_plugin(): void
    {
        $this->assertStringContainsString('guardian:prune', $this->scheduled());
    }

    public function test_pruning_is_not_scheduled_when_disabled(): void
    {
        config(['guardian.prune.schedule' => false]);

        $this->assertStringNotContainsString('guardian:prune', $this->scheduled());
    }
}
