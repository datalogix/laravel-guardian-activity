<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Commands;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\TestCase;
use Illuminate\Support\Facades\DB;

class PruneCommandTest extends TestCase
{
    protected function fortresses(): array
    {
        return [Fortress::make()->basic()->plugin(ActivityPlugin::make())];
    }

    protected function record(AccountEvent $event): void
    {
        Guardian::recordAccountEvent($this->createUser(), $event);
    }

    protected function types(): array
    {
        return DB::table(config('guardian-activity.table'))->pluck('type')->all();
    }

    public function test_it_prunes_the_events_older_than_the_configured_days(): void
    {
        $this->record(AccountEvent::LoginSucceeded);
        $this->travel(91)->days();
        $this->record(AccountEvent::LoginFailed);

        $this->artisan('guardian:prune')
            ->expectsOutput('Pruned 1 account event(s).')
            ->assertSuccessful();

        $this->assertSame(['login_failed'], $this->types());
    }

    public function test_the_days_come_from_the_config(): void
    {
        config(['guardian-activity.prune_days' => 5]);
        $this->record(AccountEvent::LoginSucceeded);
        $this->travel(10)->days();

        $this->artisan('guardian:prune')->assertSuccessful();

        $this->assertSame([], $this->types());
    }

    public function test_the_days_can_be_given(): void
    {
        $this->record(AccountEvent::LoginSucceeded);
        $this->travel(10)->days();

        $this->artisan('guardian:prune', ['--days' => ['account-events=5']])->assertSuccessful();

        $this->assertSame([], $this->types());
    }

    public function test_days_that_are_not_a_whole_number_prune_nothing(): void
    {
        $this->record(AccountEvent::LoginSucceeded);
        $this->travel(100)->days();

        $this->artisan('guardian:prune', ['--days' => ['account-events=ninety']])
            ->expectsOutput('The days of [account-events] must be a whole number, 0 or more.')
            ->assertFailed();

        $this->assertSame(['login_succeeded'], $this->types());
    }
}
