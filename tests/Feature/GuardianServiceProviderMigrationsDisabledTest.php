<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('guardian.migrations', false);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

test('the migration is not loaded when disabled', function () {
    expect(implode('|', $this->loadedMigrations()))->not->toContain('create_account_events_table');
});
