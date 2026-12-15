<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Enums\AccountEvent;
use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

test('a fortress without the plugin keeps nothing', function () {
    $this->record(AccountEvent::LoggedIn);

    expect($this->fortress()->hasPlugin(ActivityPlugin::class))->toBeFalse();
    expect(ActivityPlugin::keepsFor($this->fortress(), AccountEvent::LoggedIn))->toBeFalse();
    expect($this->types())->toBe([]);
});

test('the migration is not loaded without the plugin', function () {
    expect($this->migrationPaths())->not->toContain('create_account_events_table');
});
