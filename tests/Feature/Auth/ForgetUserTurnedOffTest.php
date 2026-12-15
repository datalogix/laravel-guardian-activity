<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\ForgetsActivity;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ForgetsActivity::class);

defineEnvironment(function ($app) {
    $app['config']->set('guardian.forget_deleted_users', false);

    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

test('the config turns it off', function () {
    $user = $this->createUser();
    $this->keptAbout($user);

    $user->delete();

    expect($this->rowsOf($user))->toBe(1);
});
