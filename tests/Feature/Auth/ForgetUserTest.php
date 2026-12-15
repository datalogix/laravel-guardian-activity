<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\ForgetsActivity;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(ForgetsActivity::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make())]);
});

test('forget user deletes the activity of the user only', function () {
    $user = $this->createUser();
    $other = $this->createUser();
    $this->keptAbout($user);
    $this->keptAbout($other);

    Guardian::forgetUser($user);

    expect($this->rowsOf($user))->toBe(0);
    expect($this->rowsOf($other))->toBe(1);
});

test('deleting the user forgets its activity', function () {
    $user = $this->createUser();
    $this->keptAbout($user);

    $user->delete();

    expect($this->rowsOf($user))->toBe(0);
});
