<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Commands;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Support\Auth\ActivityLog;
use Illuminate\Support\Facades\DB;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

function recordForANewUser(AccountEvent $event): void
{
    Guardian::recordAccountEvent(test()->createUser(), $event);
}

function keptTypes(): array
{
    return DB::table(config('guardian-activity.tables.account_events'))->pluck('type')->all();
}

it('prunes the events older than the configured days', function () {
    recordForANewUser(AccountEvent::LoggedIn);
    $this->travel(91)->days();
    recordForANewUser(AccountEvent::LoginFailed);

    $this->artisan('guardian:prune')
        ->expectsOutput('Pruned 1 account event(s).')
        ->assertSuccessful();

    expect(keptTypes())->toBe(['login_failed']);
});

test('the days come from the config', function () {
    config(['guardian-activity.prune.account_events_days' => 5]);
    recordForANewUser(AccountEvent::LoggedIn);
    $this->travel(10)->days();

    $this->artisan('guardian:prune')->assertSuccessful();

    expect(keptTypes())->toBe([]);
});

test('the days can be given', function () {
    recordForANewUser(AccountEvent::LoggedIn);
    $this->travel(10)->days();

    $this->artisan('guardian:prune', ['--days' => ['account-events=5']])->assertSuccessful();

    expect(keptTypes())->toBe([]);
});

test('days that are not a whole number prune nothing', function () {
    recordForANewUser(AccountEvent::LoggedIn);
    $this->travel(100)->days();

    $this->artisan('guardian:prune', ['--days' => ['account-events=ninety']])
        ->expectsOutput('The days of [account-events] must be a whole number, 0 or more.')
        ->assertFailed();

    expect(keptTypes())->toBe(['logged_in']);
});

test('pruning goes in batches until none is left', function () {
    foreach (range(1, 5) as $i) {
        recordForANewUser(AccountEvent::LoggedIn);
    }

    $this->travel(10)->days();
    recordForANewUser(AccountEvent::LoginFailed);

    $deletes = 0;
    DB::listen(function ($query) use (&$deletes) {
        $deletes += str_starts_with(strtolower($query->sql), 'delete') ? 1 : 0;
    });

    expect(app(ActivityLog::class)->prune(5, batchSize: 2))->toBe(5);
    expect($deletes)->toBe(3);
    expect(keptTypes())->toBe(['login_failed']);
});
