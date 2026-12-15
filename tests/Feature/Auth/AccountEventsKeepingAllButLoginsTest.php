<?php

namespace Datalogix\GuardianActivity\Tests\Feature\Auth;

use Datalogix\Guardian\Fortress;
use Datalogix\GuardianActivity\ActivityPlugin;
use Datalogix\GuardianActivity\Tests\Concerns\KeepsAccountEvents;
use Datalogix\GuardianActivity\Tests\Concerns\LogsInWithAPassword;
use Illuminate\Support\Facades\Notification;

use function Orchestra\Testbench\Pest\defineEnvironment;

uses(KeepsAccountEvents::class, LogsInWithAPassword::class);

defineEnvironment(function () {
    $this->withFortresses(fn (): array => [Fortress::make()->basic()->plugin(ActivityPlugin::make(except: ['logged_in']))]);
});

beforeEach(function () {
    Notification::fake();
});

test('a fortress leaves out what it asks to', function () {
    $this->login('wrong-password');
    $this->login();

    expect($this->types())->toBe(['login_failed']);
});
