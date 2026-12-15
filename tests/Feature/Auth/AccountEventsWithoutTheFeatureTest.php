<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;
use Datalogix\GuardianActivity\Tests\Concerns\LogsInWithAPassword;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class, LogsInWithAPassword::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

beforeEach(function () {
    Notification::fake();
});

test('nothing is kept without the feature', function () {
    $this->login();

    expect($this->types())->toBe([]);
    expect($this->migrationPaths())->not->toContain('create_account_events_table');
});
