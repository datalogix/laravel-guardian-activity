<?php

namespace Datalogix\GuardianActivity\Tests\Feature;

use Datalogix\Guardian\Fortress;

use function Orchestra\Testbench\Pest\defineEnvironment;

defineEnvironment(function () {
    $this->argv = $_SERVER['argv'];
    $_SERVER['argv'] = ['artisan', 'migrate:rollback'];

    $this->withFortresses(fn (): array => [Fortress::make()->basic()]);
});

afterEach(function () {
    $_SERVER['argv'] = $this->argv;
});

test('rolling back finds the migration once no fortress uses the plugin', function () {
    expect(implode('|', $this->loadedMigrations()))->toContain('create_account_events_table');
});
