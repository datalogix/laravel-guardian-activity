<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function ($app) {
    $app['config']->set('guardian.migrations', false);

    $this->argv = $_SERVER['argv'];
    $_SERVER['argv'] = ['artisan', 'migrate:rollback'];

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
});

test('rolling back does not load it either', function () {
    expect(implode('|', $this->loadedMigrations()))->not->toContain('create_account_events_table');
});
